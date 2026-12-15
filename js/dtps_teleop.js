/**
 * Teleoperation of a Duckiebot over DTPS, shared by the Mission Control keyboard controller block
 * and the Control tab.
 *
 *   const teleop = DTPSTeleop.create(robotName, {hz: 20, onStatus: (status, text) => {...}});
 *   await teleop.takeover();          // disables the autopilot, then arms (rejects if the robot does not ack)
 *   teleop.drive(0.6, 0.0);           // forward / steer in [-1, 1], scaled by the speed and the calibration
 *   teleop.release();                 // stops the wheels and disarms; the autopilot is NOT restored
 *   await teleop.estop(true);         // emergency stop (actuator/wheels/base/estop)
 *
 * Wheel commands (`actuator/wheels/base/pwm`) are sent one at a time, in order: a command is only
 * posted once the previous one has completed, and a newer target always replaces a pending one, so
 * an old movement command can never reach the driver after a stop. While driving, commands are
 * streamed at `hz` (the wheels driver stops by itself when it receives nothing for a while); once
 * the target is zero a single stop is sent and the stream pauses.
 *
 * Requires: dtps_client.js, robot_calibration.js
 */
(function () {
    "use strict";
    if (window.DTPSTeleop !== undefined) return;  // already loaded

    const WHEELS_TOPIC = "actuator/wheels/base/pwm";
    const ESTOP_TOPIC = "actuator/wheels/base/estop";
    const AUTOPILOT_TOPIC = "node/control_mapper/autopilot";
    // full-scale velocities (speed = 1): same values the Control tab has always used
    const V_MAX = 0.5;              // m/s
    const OMEGA_MAX = 8.3 * 0.5;    // rad/s
    // after the target drops to zero, keep streaming zeros for this long before pausing
    const STOP_TAIL_MS = 300;

    class Teleop {
        constructor(robotName, options = {}) {
            this.dtps = DTPS.client(robotName);
            this.hz = Math.max(5, Math.min(50, Number(options.hz) || 20));
            this.onStatus = options.onStatus || null;
            this.calibration = RobotCalibration.DEFAULTS;
            RobotCalibration.load(robotName).then((c) => { this.calibration = c; });
            this.speed = 0.7;       // 0..1, scales V_MAX / OMEGA_MAX
            this.trim = null;       // null: use the calibration's trim
            this.armed = false;
            this.estopped = false;
            this.target = {fwd: 0, steer: 0};
            this._inflight = null;  // promise of the command being posted
            this._next = null;      // command to post once the current one completes
            this._lastNonZero = 0;
            this._timer = setInterval(() => this._tick(), 1000.0 / this.hz);
            this._estopSub = this.dtps.subscribe(ESTOP_TOPIC, (message) => {
                const active = !!(message && message.data);
                if (active === this.estopped) return;
                this.estopped = active;
                if (active) this._disarm("E-STOP");
                else this._status(this.armed ? "driving" : "stopped", this.armed ? "Driving" : "Stopped");
            });
            // no initial status callback: the caller cannot hold the instance yet, its UI starts as "Stopped"
        }

        _status(status, text) {
            if (this.onStatus) {
                try { this.onStatus(status, text); } catch (e) { console.error("teleop: onStatus failed", e); }
            }
        }

        /** Disables the autopilot (e.g. lane following) and arms the controller once the robot acks. */
        async takeover() {
            if (this.estopped) throw new Error("emergency stop is active");
            this._status("wait", "Taking over…");
            try {
                await this.dtps.publish(AUTOPILOT_TOPIC, {header: DTPS.header(), data: false});
            } catch (error) {
                this._status("stopped", "Stopped");
                throw new Error("the robot did not acknowledge the takeover: " + error.message);
            }
            this.armed = true;
            this.target = {fwd: 0, steer: 0};
            this._status("driving", "Driving");
        }

        /** Stops the wheels and disarms. The autopilot stays disabled: resuming it is a deliberate action. */
        release() {
            this._disarm("Stopped");
        }

        _disarm(text) {
            this.armed = false;
            this.target = {fwd: 0, steer: 0};
            this._send({left: 0, right: 0});
            this._status(this.estopped ? "estop" : "stopped", text);
        }

        /** Sets the target: forward and steer in [-1, 1]. Ignored unless armed. */
        drive(fwd, steer) {
            if (!this.armed || this.estopped) return;
            this.target = {
                fwd: Math.max(-1, Math.min(1, Number(fwd) || 0)),
                steer: Math.max(-1, Math.min(1, Number(steer) || 0)),
            };
        }

        /** Wheel PWM for the current target. */
        pwm() {
            const v = this.target.fwd * this.speed * V_MAX;
            const omega = this.target.steer * this.speed * OMEGA_MAX;
            const c = (this.trim === null) ? this.calibration : Object.assign({}, this.calibration, {trim: this.trim});
            return RobotCalibration.toPWM(c, v, omega);
        }

        async estop(active) {
            await this.dtps.publish(ESTOP_TOPIC, {header: DTPS.header(), data: !!active});
            // the driver echoes the flag back on the same queue (see the subscription above)
            this.estopped = !!active;
            if (active) this._disarm("E-STOP");
            else this._status(this.armed ? "driving" : "stopped", this.armed ? "Driving" : "Stopped");
        }

        _tick() {
            if (!this.armed || this.estopped) return;
            const moving = this.target.fwd !== 0 || this.target.steer !== 0;
            const now = performance.now();
            if (moving) this._lastNonZero = now;
            // stream while moving (and shortly after), then go quiet: the robot is already stopped
            if (!moving && now - this._lastNonZero > STOP_TAIL_MS) return;
            this._send(moving ? this.pwm() : {left: 0, right: 0});
        }

        // serial command queue: one request at a time, the newest pending command wins
        _send(pwm) {
            this._next = pwm;
            if (this._inflight !== null) return;
            const post = () => {
                const command = this._next;
                this._next = null;
                if (command === null) {
                    this._inflight = null;
                    return;
                }
                this._inflight = this.dtps.publish(WHEELS_TOPIC, {
                    header: DTPS.header(), left: command.left, right: command.right,
                }).catch((error) => {
                    console.warn("teleop: cannot send the wheel command", error);
                }).then(post);
            };
            post();
        }

        close() {
            clearInterval(this._timer);
            this._estopSub.close();
            if (this.armed) this.release();
        }
    }

    window.DTPSTeleop = {
        create: (robotName, options) => new Teleop(robotName, options),
        V_MAX: V_MAX,
        OMEGA_MAX: OMEGA_MAX,
    };
})();
