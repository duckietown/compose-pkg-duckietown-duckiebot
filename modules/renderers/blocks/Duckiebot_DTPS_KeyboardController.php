<?php
use \system\classes\Core;
use \system\classes\BlockRenderer;
use \system\packages\duckietown_duckiebot\Duckiebot;

/**
 * On-page D-pad / WASD teleop for Mission Control, over DTPS (no ROS needed).
 *
 * Wheel commands go straight to the wheels driver (`actuator/wheels/base/pwm`), computed from the
 * robot's kinematics calibration like the keyboard controller app does; the autopilot is disabled
 * (`node/control_mapper/autopilot`) before taking over. See js/dtps_teleop.js.
 * The sensor read-outs come from `sensor/imu/base/all`, `sensor/time_of_flight/front_center/range`
 * and `actuator/wheels/base/pwm_executed`.
 */
class Duckiebot_DTPS_KeyboardController extends BlockRenderer {

    static protected $ICON = [
        "class" => "fa",
        "name" => "gamepad"
    ];

    static protected $DEFAULT_SIZE = ['rows' => 3, 'cols' => 8];

    static protected $ARGUMENTS = [
        "hz" => [
            "name" => "Command rate (Hz)",
            "type" => "numeric",
            "mandatory" => True,
            "default" => 20
        ]
    ];

    protected static function render($id, &$args) {
        $vehicle = Duckiebot::getDuckiebotName();
        $hz = isset($args['hz']) ? max(5, min(50, intval($args['hz']))) : 20;
        $viewer_url = Duckiebot::getKeyboardControllerUrl();
        $uid = preg_replace('/[^a-zA-Z0-9_]/', '_', (string) $id);
        $can_drive = Core::isUserLoggedIn();
        ?>
        <div class="robot-kc" id="robot_kc_<?php echo htmlspecialchars($uid) ?>" tabindex="0"
             data-can-drive="<?php echo $can_drive ? '1' : '0'; ?>">
            <div class="robot-kc-toolbar">
                <label class="robot-kc-enable<?php echo $can_drive ? '' : ' is-locked'; ?>">
                    <input type="checkbox" class="robot-kc-enable-input"
                        <?php echo $can_drive ? '' : 'disabled aria-disabled="true"'; ?> />
                    <span><?php echo $can_drive ? 'Enable drive' : 'Sign in to drive'; ?></span>
                </label>
                <span class="robot-kc-status is-idle">Stopped</span>
                <span class="robot-kc-cmd" aria-live="polite">axes 0.00 / 0.00</span>
                <a class="robot-btn robot-btn-ghost robot-btn-xs"
                   href="<?php echo htmlspecialchars($viewer_url) ?>"
                   target="_blank"
                   rel="noopener noreferrer">
                    <i class="fa fa-external-link" aria-hidden="true"></i> Full viewer
                </a>
            </div>

            <div class="robot-kc-body">
                <div class="robot-kc-col robot-kc-col-sensors" aria-label="IMU and left wheel">
                    <div class="robot-kc-sensor-card">
                        <div class="robot-kc-sensor-head">
                            <span class="robot-kc-sensor-label">IMU accel</span>
                            <span class="robot-kc-imu-readout">0.00 g</span>
                        </div>
                        <div class="robot-kc-imu" title="IMU linear acceleration (x/y)">
                            <div class="robot-kc-imu-ring"></div>
                            <div class="robot-kc-imu-dot"></div>
                        </div>
                    </div>
                    <div class="robot-kc-sensor-card robot-kc-sensor-card-wheel">
                        <div class="robot-kc-sensor-head">
                            <span class="robot-kc-sensor-label">Left wheel</span>
                            <span class="robot-kc-wheel-readout robot-kc-wheel-left-readout">0.00</span>
                        </div>
                        <div class="robot-kc-wheel" title="Left wheel PWM duty cycle (executed)">
                            <div class="robot-kc-wheel-track"></div>
                            <div class="robot-kc-wheel-pos"></div>
                            <div class="robot-kc-wheel-neg"></div>
                        </div>
                    </div>
                </div>

                <div class="robot-kc-drive">
                    <div class="robot-kc-pad" aria-label="D-pad">
                        <button type="button" class="robot-kc-btn robot-kc-up" data-dir="up" title="Forward (W / up)">
                            <i class="fa fa-arrow-up" aria-hidden="true"></i>
                        </button>
                        <button type="button" class="robot-kc-btn robot-kc-left" data-dir="left" title="Left (A / left)">
                            <i class="fa fa-arrow-left" aria-hidden="true"></i>
                        </button>
                        <button type="button" class="robot-kc-btn robot-kc-center robot-kc-estop"
                                title="<?php echo $can_drive ? 'Emergency stop (E)' : 'Sign in to use e-stop'; ?>"
                                <?php echo $can_drive ? '' : 'disabled aria-disabled="true"'; ?>>
                            <span class="robot-kc-estop-mark">E-STOP</span>
                        </button>
                        <button type="button" class="robot-kc-btn robot-kc-right" data-dir="right" title="Right (D / right)">
                            <i class="fa fa-arrow-right" aria-hidden="true"></i>
                        </button>
                        <button type="button" class="robot-kc-btn robot-kc-down" data-dir="down" title="Back (S / down)">
                            <i class="fa fa-arrow-down" aria-hidden="true"></i>
                        </button>
                    </div>
                    <p class="robot-kc-hint">WASD / arrows · Space stops · E e-stop</p>
                </div>

                <div class="robot-kc-col robot-kc-col-sensors" aria-label="ToF and right wheel">
                    <div class="robot-kc-sensor-card">
                        <div class="robot-kc-sensor-head">
                            <span class="robot-kc-sensor-label">ToF range</span>
                            <span class="robot-kc-tof-readout">— cm</span>
                        </div>
                        <div class="robot-kc-tof" title="Front ToF range">
                            <div class="robot-kc-tof-bg"></div>
                            <div class="robot-kc-tof-fill"></div>
                        </div>
                    </div>
                    <div class="robot-kc-sensor-card robot-kc-sensor-card-wheel">
                        <div class="robot-kc-sensor-head">
                            <span class="robot-kc-sensor-label">Right wheel</span>
                            <span class="robot-kc-wheel-readout robot-kc-wheel-right-readout">0.00</span>
                        </div>
                        <div class="robot-kc-wheel" title="Right wheel PWM duty cycle (executed)">
                            <div class="robot-kc-wheel-track"></div>
                            <div class="robot-kc-wheel-pos"></div>
                            <div class="robot-kc-wheel-neg"></div>
                        </div>
                    </div>
                </div>

                <div class="robot-kc-side">
                    <div class="robot-kc-speed-head">
                        <label class="robot-kc-speed-label" for="robot_kc_speed_<?php echo htmlspecialchars($uid) ?>">Speed</label>
                        <div class="robot-kc-speed-val">70%</div>
                    </div>
                    <div class="robot-kc-speed-row">
                        <input id="robot_kc_speed_<?php echo htmlspecialchars($uid) ?>"
                               class="robot-kc-speed"
                               type="range" min="0.2" max="1" step="0.05" value="0.7"
                               orient="vertical"
                               aria-orientation="vertical" />
                    </div>
                    <div class="robot-kc-trim-block">
                        <div class="robot-kc-trim-head">
                            <label class="robot-kc-trim-label" for="robot_kc_trim_<?php echo htmlspecialchars($uid) ?>">Trim</label>
                            <div class="robot-kc-trim-val">0.00</div>
                        </div>
                        <input id="robot_kc_trim_<?php echo htmlspecialchars($uid) ?>"
                               class="robot-kc-trim"
                               type="range" min="-0.2" max="0.2" step="0.01" value="0"
                               title="<?php echo $can_drive ? 'Trim (C / V): left/right balance of the wheel commands sent by this page' : 'Sign in to adjust trim'; ?>"
                               aria-label="Kinematics trim"
                               <?php echo $can_drive ? '' : 'disabled aria-disabled="true"'; ?> />
                    </div>
                    <p class="robot-kc-hint robot-kc-hint-side">Enable, then hold D-pad / WASD.</p>
                </div>
            </div>
        </div>

        <style type="text/css">
            #<?php echo htmlspecialchars($id) ?>.block_renderer_canvas {
                overflow: visible;
            }
            #<?php echo htmlspecialchars($id) ?> .block_renderer_header,
            #<?php echo htmlspecialchars($id) ?> .block_renderer_menu_icon,
            #<?php echo htmlspecialchars($id) ?> .block_renderer_menu_icon .btn-group {
                overflow: visible;
            }
            #<?php echo htmlspecialchars($id) ?> .block_renderer_menu_icon .dropdown-menu {
                right: 0;
                left: auto;
                z-index: 1050;
            }
            #<?php echo htmlspecialchars($id) ?>.block_renderer_canvas > table {
                height: 100%;
                table-layout: fixed;
            }
            #<?php echo htmlspecialchars($id) ?> .block_renderer_container {
                height: 100%;
                overflow: hidden;
            }
            #<?php echo htmlspecialchars($id) ?> .block_renderer_container > td {
                height: 100%;
                vertical-align: top;
                overflow: hidden;
                position: relative;
            }
            #<?php echo htmlspecialchars($id) ?> .robot-kc {
                --kc-accent: var(--r-fill, #2c5686);
                --kc-accent-soft: var(--r-info-bg, rgba(38, 164, 234, 0.16));
                --kc-accent-mid: color-mix(in srgb, var(--r-fill, #2c5686) 34%, transparent);
                --kc-stop: var(--r-bad, #dc2626);
                --kc-stop-deep: var(--r-bad, #b91c1c);
                --kc-stop-bg: var(--r-bad-bg, rgba(220, 38, 38, 0.16));
                box-sizing: border-box;
                position: absolute;
                inset: 0;
                display: flex;
                flex-direction: column;
                gap: 6px;
                padding: 4px 10px 8px;
                outline: none;
                user-select: none;
                -webkit-user-select: none;
                overflow: hidden;
                background: transparent;
                color: var(--r-text, #1a1d26);
            }
            #<?php echo htmlspecialchars($id) ?> .robot-kc:focus {
                box-shadow: inset 0 0 0 2px var(--r-focus-ring, rgba(44, 86, 134, 0.35));
            }
            #<?php echo htmlspecialchars($id) ?> .robot-kc-toolbar {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 6px 10px;
                flex: 0 0 auto;
                padding-bottom: 4px;
                border-bottom: 1px solid var(--r-border, #dde1ea);
            }
            #<?php echo htmlspecialchars($id) ?> .robot-kc-enable {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                margin: 0;
                font-weight: 600;
                font-size: var(--r-fs-lg);
                cursor: pointer;
                color: var(--r-text, #1a1d26);
            }
            #<?php echo htmlspecialchars($id) ?> .robot-kc-status {
                font-size: var(--r-fs-sm);
                padding: 2px 8px;
                border-radius: 999px;
                background: var(--kc-accent-soft);
                color: var(--kc-accent);
            }
            #<?php echo htmlspecialchars($id) ?> .robot-kc-status.is-on {
                background: var(--r-ok-bg, rgba(34, 197, 94, 0.18));
                color: var(--r-ok, #15803d);
            }
            #<?php echo htmlspecialchars($id) ?> .robot-kc-status.is-wait {
                background: var(--r-warn-bg, rgba(242, 197, 17, 0.22));
                color: var(--r-warn, #a16207);
            }
            #<?php echo htmlspecialchars($id) ?> .robot-kc-status.is-estop {
                background: var(--kc-stop-bg);
                color: var(--kc-stop-deep);
                font-weight: 700;
            }
            #<?php echo htmlspecialchars($id) ?> .robot-kc-cmd {
                font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
                font-size: var(--r-fs-sm);
                color: var(--r-muted, #6b7280);
                margin-left: auto;
            }
            #<?php echo htmlspecialchars($id) ?> .robot-kc-body {
                flex: 1 1 auto;
                min-height: 0;
                display: grid;
                grid-template-columns: minmax(96px, 0.95fr) minmax(150px, 1.2fr) minmax(96px, 0.95fr) minmax(84px, 0.6fr);
                gap: 8px 10px;
                align-items: stretch;
                justify-items: stretch;
                overflow: hidden;
            }
            #<?php echo htmlspecialchars($id) ?> .robot-kc-col-sensors {
                display: flex;
                flex-direction: column;
                gap: 8px;
                min-width: 0;
                min-height: 0;
                height: 100%;
                overflow: hidden;
            }
            #<?php echo htmlspecialchars($id) ?> .robot-kc-sensor-card {
                flex: 1 1 0;
                min-height: 0;
                display: flex;
                flex-direction: column;
                align-items: center;
                gap: 4px;
                padding: 6px;
                border: 1px solid var(--r-border, #dde1ea);
                border-radius: 10px;
                background: var(--r-surface, #f4f6fa);
                overflow: hidden;
            }
            #<?php echo htmlspecialchars($id) ?> .robot-kc-sensor-card-wheel {
                flex: 1.05 1 0;
            }
            #<?php echo htmlspecialchars($id) ?> .robot-kc-sensor-head {
                width: 100%;
                display: flex;
                align-items: baseline;
                justify-content: space-between;
                gap: 6px;
                flex: 0 0 auto;
            }
            #<?php echo htmlspecialchars($id) ?> .robot-kc-sensor-label {
                margin: 0;
                font-size: var(--r-fs-xs);
                font-weight: 700;
                color: var(--kc-accent);
                text-transform: uppercase;
                letter-spacing: 0.03em;
            }
            #<?php echo htmlspecialchars($id) ?> .robot-kc-imu-readout,
            #<?php echo htmlspecialchars($id) ?> .robot-kc-tof-readout,
            #<?php echo htmlspecialchars($id) ?> .robot-kc-wheel-readout {
                font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
                font-size: var(--r-fs-sm);
                font-weight: 700;
                color: var(--r-text, #1a1d26);
                margin: 0;
            }
            #<?php echo htmlspecialchars($id) ?> .robot-kc-imu,
            #<?php echo htmlspecialchars($id) ?> .robot-kc-tof {
                position: relative;
                flex: 1 1 auto;
                min-height: 0;
                width: auto;
                max-width: 100%;
                aspect-ratio: 1;
                height: auto;
                max-height: 100%;
                align-self: center;
            }
            #<?php echo htmlspecialchars($id) ?> .robot-kc-imu-ring {
                position: absolute;
                inset: 0;
                border-radius: 50%;
                background: var(--kc-accent-mid);
                box-shadow: inset 0 0 0 2px color-mix(in srgb, var(--r-fill, #2c5686) 35%, transparent);
            }
            #<?php echo htmlspecialchars($id) ?> .robot-kc-imu-dot {
                position: absolute;
                width: 18%;
                height: 18%;
                border-radius: 50%;
                background: var(--kc-accent);
                box-shadow: 0 0 0 2px var(--r-card, #fff);
                left: 50%;
                bottom: 50%;
                transform: translate(-50%, 50%);
                transition: left 0.08s linear, bottom 0.08s linear;
            }
            #<?php echo htmlspecialchars($id) ?> .robot-kc-tof-bg,
            #<?php echo htmlspecialchars($id) ?> .robot-kc-tof-fill {
                position: absolute;
                inset: 0;
                border-radius: 50%;
                background: conic-gradient(
                    from 315deg,
                    var(--kc-accent-mid) 90deg,
                    rgba(0, 0, 0, 0) 0deg
                );
            }
            #<?php echo htmlspecialchars($id) ?> .robot-kc-tof-fill {
                inset: auto;
                width: 100%;
                height: 100%;
                left: 50%;
                top: 50%;
                transform: translate(-50%, -50%);
                background: conic-gradient(
                    from 315deg,
                    var(--kc-accent) 90deg,
                    rgba(0, 0, 0, 0) 0deg
                );
                transition: width 0.12s linear, height 0.12s linear;
            }
            #<?php echo htmlspecialchars($id) ?> .robot-kc-wheel {
                position: relative;
                flex: 1 1 auto;
                min-height: 0;
                width: min(44px, 40%);
                max-height: 100%;
            }
            #<?php echo htmlspecialchars($id) ?> .robot-kc-wheel-track {
                position: absolute;
                inset: 0;
                border-radius: 6px;
                background: var(--kc-accent-mid);
            }
            #<?php echo htmlspecialchars($id) ?> .robot-kc-wheel-pos,
            #<?php echo htmlspecialchars($id) ?> .robot-kc-wheel-neg {
                position: absolute;
                left: 0;
                width: 100%;
                height: 0%;
                background: var(--kc-accent);
            }
            #<?php echo htmlspecialchars($id) ?> .robot-kc-wheel-pos {
                bottom: 50%;
                border-radius: 6px 6px 0 0;
            }
            #<?php echo htmlspecialchars($id) ?> .robot-kc-wheel-neg {
                top: 50%;
                border-radius: 0 0 6px 6px;
            }
            #<?php echo htmlspecialchars($id) ?> .robot-kc-drive {
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                gap: 6px;
                min-width: 0;
                min-height: 0;
                height: 100%;
                padding: 8px;
                border: 1px solid var(--r-border, #dde1ea);
                border-radius: 12px;
                background: var(--r-surface, #f4f6fa);
                overflow: visible;
                container-type: size;
            }
            #<?php echo htmlspecialchars($id) ?> .robot-kc-pad {
                display: grid;
                flex: 0 0 auto;
                width: min(100%, calc(100cqh - 28px));
                max-width: 100%;
                aspect-ratio: 1;
                height: auto;
                grid-template-columns: 1fr 1fr 1fr;
                grid-template-rows: 1fr 1fr 1fr;
                gap: 6px;
                grid-template-areas:
                    ". up ."
                    "left center right"
                    ". down .";
            }
            #<?php echo htmlspecialchars($id) ?> .robot-kc-up { grid-area: up; }
            #<?php echo htmlspecialchars($id) ?> .robot-kc-left { grid-area: left; }
            #<?php echo htmlspecialchars($id) ?> .robot-kc-center { grid-area: center; }
            #<?php echo htmlspecialchars($id) ?> .robot-kc-right { grid-area: right; }
            #<?php echo htmlspecialchars($id) ?> .robot-kc-down { grid-area: down; }
            #<?php echo htmlspecialchars($id) ?> .robot-kc-btn {
                margin: 0;
                width: 100%;
                height: 100%;
                border: 2px solid var(--r-border-strong, #c9ced8);
                border-radius: 12px;
                background: var(--r-card, #fff);
                color: var(--r-text, #1a1d26);
                font-size: clamp(14px, 2.2cqw, 22px);
                line-height: 1;
                cursor: pointer;
                touch-action: none;
            }
            #<?php echo htmlspecialchars($id) ?> .robot-kc-btn.is-active {
                background: var(--kc-accent);
                border-color: var(--kc-accent);
                color: var(--r-on-fill, #fff);
            }
            #<?php echo htmlspecialchars($id) ?> .robot-kc-estop {
                border-color: var(--kc-stop-deep);
                background: var(--r-bad-bg, #fee2e2);
                color: var(--kc-stop-deep);
                font-weight: 800;
                letter-spacing: 0.04em;
            }
            #<?php echo htmlspecialchars($id) ?> .robot-kc-estop-mark {
                display: block;
                font-size: clamp(10px, 1.6cqw, 13px);
                line-height: 1.1;
            }
            #<?php echo htmlspecialchars($id) ?> .robot-kc-estop.is-latched,
            #<?php echo htmlspecialchars($id) ?> .robot-kc.is-estop .robot-kc-estop {
                background: var(--kc-stop);
                border-color: var(--kc-stop-deep);
                color: var(--r-on-fill, #fff);
            }
            #<?php echo htmlspecialchars($id) ?> .robot-kc-side {
                min-width: 0;
                min-height: 0;
                height: 100%;
                display: flex;
                flex-direction: column;
                align-items: center;
                gap: 6px;
                padding: 8px 6px;
                border: 1px solid var(--r-border, #dde1ea);
                border-radius: 10px;
                background: var(--r-surface, #f4f6fa);
                overflow: hidden;
            }
            #<?php echo htmlspecialchars($id) ?> .robot-kc-speed-head {
                width: 100%;
                display: flex;
                flex-direction: column;
                align-items: center;
                gap: 2px;
                flex: 0 0 auto;
            }
            #<?php echo htmlspecialchars($id) ?> .robot-kc-speed-label {
                margin: 0;
                font-weight: 700;
                font-size: var(--r-fs-xs);
                text-transform: uppercase;
                letter-spacing: 0.03em;
                color: var(--kc-accent);
            }
            #<?php echo htmlspecialchars($id) ?> .robot-kc-speed-row {
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                flex: 1 1 auto;
                min-height: 0;
                width: 100%;
                padding: 4px 0;
                border-radius: 8px;
                background: var(--r-hover, rgba(15, 61, 92, 0.04));
            }
            #<?php echo htmlspecialchars($id) ?> .robot-kc-speed {
                width: 28px;
                height: 100%;
                min-height: 56px;
                margin: 0;
                writing-mode: vertical-lr;
                direction: rtl;
                appearance: slider-vertical;
                -webkit-appearance: slider-vertical;
                accent-color: var(--kc-accent);
            }
            #<?php echo htmlspecialchars($id) ?> .robot-kc-speed-val {
                font-variant-numeric: tabular-nums;
                font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
                font-weight: 800;
                color: var(--r-text, #1a1d26);
                font-size: var(--r-fs-xl);
                line-height: 1.1;
            }
            #<?php echo htmlspecialchars($id) ?> .robot-kc-trim-block {
                width: 100%;
                flex: 0 0 auto;
                display: flex;
                flex-direction: column;
                align-items: stretch;
                gap: 2px;
                padding: 4px 4px 2px;
                border-radius: 8px;
                background: var(--r-hover, rgba(15, 61, 92, 0.04));
                border: 1px dashed var(--r-border, #dde1ea);
            }
            #<?php echo htmlspecialchars($id) ?> .robot-kc-trim-head {
                display: flex;
                align-items: baseline;
                justify-content: space-between;
                gap: 4px;
            }
            #<?php echo htmlspecialchars($id) ?> .robot-kc-trim-label {
                margin: 0;
                font-weight: 600;
                font-size: var(--r-fs-xs);
                text-transform: uppercase;
                letter-spacing: 0.03em;
                color: var(--r-muted, #6b7280);
            }
            #<?php echo htmlspecialchars($id) ?> .robot-kc-trim-val {
                font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
                font-size: var(--r-fs-xs);
                font-weight: 600;
                color: var(--r-muted, #6b7280);
            }
            #<?php echo htmlspecialchars($id) ?> .robot-kc-trim {
                width: 100%;
                height: 18px;
                margin: 0;
                accent-color: var(--r-control-border, #8b929e);
                opacity: 0.92;
            }
            #<?php echo htmlspecialchars($id) ?> .robot-kc-hint {
                margin: 0;
                font-size: var(--r-fs-sm);
                line-height: 1.3;
                color: var(--r-muted, #6b7280);
                text-align: center;
                flex: 0 0 auto;
            }
            #<?php echo htmlspecialchars($id) ?> .robot-kc-hint-side {
                text-align: center;
                font-size: var(--r-fs-xs);
                max-width: 9em;
            }
            #<?php echo htmlspecialchars($id) ?> .robot-kc.is-disabled .robot-kc-btn[data-dir] {
                opacity: 0.45;
                pointer-events: none;
            }
            #<?php echo htmlspecialchars($id) ?> .robot-kc.is-estop .robot-kc-btn[data-dir] {
                opacity: 0.35;
                pointer-events: none;
            }
            @media (max-width: 900px) {
                #<?php echo htmlspecialchars($id) ?> .robot-kc {
                    position: relative;
                    inset: auto;
                    height: 100%;
                }
                #<?php echo htmlspecialchars($id) ?> .robot-kc-body {
                    grid-template-columns: 1fr 1fr;
                    grid-template-rows: auto auto;
                    overflow: auto;
                }
                #<?php echo htmlspecialchars($id) ?> .robot-kc-drive {
                    grid-column: 1 / -1;
                    min-height: 200px;
                    container-type: normal;
                }
                #<?php echo htmlspecialchars($id) ?> .robot-kc-pad {
                    width: min(100%, 220px);
                }
                #<?php echo htmlspecialchars($id) ?> .robot-kc-side {
                    grid-column: 1 / -1;
                    flex-direction: row;
                    flex-wrap: wrap;
                    align-items: center;
                    min-height: 64px;
                }
                #<?php echo htmlspecialchars($id) ?> .robot-kc-speed-row {
                    flex: 1 1 140px;
                }
                #<?php echo htmlspecialchars($id) ?> .robot-kc-speed {
                    writing-mode: horizontal-tb;
                    direction: ltr;
                    appearance: auto;
                    -webkit-appearance: auto;
                    width: 100%;
                    height: 28px;
                    min-height: 0;
                }
                #<?php echo htmlspecialchars($id) ?> .robot-kc-trim-block {
                    flex: 1 1 160px;
                }
                #<?php echo htmlspecialchars($id) ?> .robot-kc-hint-side {
                    max-width: none;
                    text-align: left;
                }
            }
        </style>

        <script src="<?php echo Core::getJSscriptURL('cbor.min.js', 'duckietown_duckiebot'); ?>"></script>
        <script src="<?php echo Core::getJSscriptURL('dtps_client.js', 'duckietown_duckiebot'); ?>"></script>
        <script src="<?php echo Core::getJSscriptURL('robot_calibration.js', 'duckietown_duckiebot'); ?>"></script>
        <script src="<?php echo Core::getJSscriptURL('dtps_teleop.js', 'duckietown_duckiebot'); ?>"></script>

        <?php if (!$can_drive): ?>
        <script type="text/javascript">
        (function () {
            var root = document.getElementById(<?php echo json_encode((string) $id, JSON_HEX_TAG | JSON_HEX_AMP) ?>);
            if (!root) return;
            var statusEl = root.querySelector('.robot-kc-status');
            if (statusEl) {
                statusEl.textContent = 'Sign in to drive';
                statusEl.className = 'robot-kc-status is-wait';
            }
        })();
        </script>
        <?php else: ?>
        <script type="text/javascript">
        (function () {
            var root = document.getElementById(<?php echo json_encode((string) $id, JSON_HEX_TAG | JSON_HEX_AMP) ?>);
            if (!root) return;
            // Prevent double-init if the block script is evaluated twice
            if (root.getAttribute('data-kc-bound') === '1') return;
            root.setAttribute('data-kc-bound', '1');

            var box = root.querySelector('.robot-kc');
            var enable = root.querySelector('.robot-kc-enable-input');
            var statusEl = root.querySelector('.robot-kc-status');
            var cmdEl = root.querySelector('.robot-kc-cmd');
            var speed = root.querySelector('.robot-kc-speed');
            var speedVal = root.querySelector('.robot-kc-speed-val');
            var trim = root.querySelector('.robot-kc-trim');
            var trimVal = root.querySelector('.robot-kc-trim-val');
            var estopBtn = root.querySelector('.robot-kc-estop');
            var buttons = root.querySelectorAll('.robot-kc-btn[data-dir]');

            var robotName = <?php echo json_encode($vehicle, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
            var periodHz = <?php echo json_encode($hz) ?>;
            var trimStorageKey = 'duckietown.teleop_trim.' + (robotName || 'local');
            var tofMaxM = 1.2;

            var imuDot = root.querySelector('.robot-kc-imu-dot');
            var imuReadout = root.querySelector('.robot-kc-imu-readout');
            var tofFill = root.querySelector('.robot-kc-tof-fill');
            var tofReadout = root.querySelector('.robot-kc-tof-readout');
            var leftWheelPos = root.querySelectorAll('.robot-kc-col-sensors')[0].querySelector('.robot-kc-wheel-pos');
            var leftWheelNeg = root.querySelectorAll('.robot-kc-col-sensors')[0].querySelector('.robot-kc-wheel-neg');
            var leftWheelReadout = root.querySelector('.robot-kc-wheel-left-readout');
            var rightWheelPos = root.querySelectorAll('.robot-kc-col-sensors')[1].querySelector('.robot-kc-wheel-pos');
            var rightWheelNeg = root.querySelectorAll('.robot-kc-col-sensors')[1].querySelector('.robot-kc-wheel-neg');
            var rightWheelReadout = root.querySelector('.robot-kc-wheel-right-readout');

            var Keys = {
                UP: 38, DOWN: 40, LEFT: 37, RIGHT: 39,
                W: 87, A: 65, S: 83, D: 68, SPACE: 32,
                E: 69, C: 67, V: 86
            };
            var pressed = { up: false, down: false, left: false, right: false };
            var dtps = DTPS.client(robotName);
            var teleop = DTPSTeleop.create(robotName, { hz: periodHz, onStatus: onTeleopStatus });
            var armed = false;

            function setStatus(text, cls) {
                statusEl.textContent = text;
                statusEl.className = 'robot-kc-status' + (cls ? ' ' + cls : '');
            }

            function onTeleopStatus(status, text) {
                if (status === 'driving') setStatus(text, 'is-on');
                else if (status === 'wait') setStatus(text, 'is-wait');
                else if (status === 'estop') setStatus(text, 'is-estop');
                else setStatus(text, 'is-idle');
                if (status === 'estop' || (status === 'stopped' && armed)) {
                    // disarmed by the robot (e-stop) or by a release
                    armed = false;
                    enable.checked = false;
                    box.classList.add('is-disabled');
                    stopAll();
                }
                box.classList.toggle('is-estop', teleop.estopped);
                if (estopBtn) estopBtn.classList.toggle('is-latched', teleop.estopped);
            }

            function setCmdLabel(fwd, steer) {
                cmdEl.textContent = 'axes ' + fwd.toFixed(2) + ' / ' + steer.toFixed(2);
            }

            function driving() {
                return !!(armed && !teleop.estopped);
            }

            function syncButtons() {
                Array.prototype.forEach.call(buttons, function (btn) {
                    var dir = btn.getAttribute('data-dir');
                    btn.classList.toggle('is-active', !!pressed[dir]);
                });
            }

            function updateTarget() {
                var fwd = driving() ? (pressed.up ? 1 : 0) - (pressed.down ? 1 : 0) : 0;
                var steer = driving() ? (pressed.left ? 1 : 0) - (pressed.right ? 1 : 0) : 0;
                teleop.drive(fwd, steer);
                setCmdLabel(fwd * teleop.speed, steer * teleop.speed);
            }

            function stopAll() {
                pressed.up = pressed.down = pressed.left = pressed.right = false;
                syncButtons();
                updateTarget();
            }

            function toggleEstop() {
                teleop.estop(!teleop.estopped).catch(function (error) {
                    console.warn('Cannot send the emergency stop: ', error);
                    setStatus('Switchboard error', 'is-estop');
                });
            }

            function setWheelBar(posEl, negEl, readoutEl, pwm) {
                var v = Number(pwm) || 0;
                var pct = Math.min(100, Math.abs(v) * 100);
                posEl.style.height = (v > 0 ? pct : 0) + '%';
                negEl.style.height = (v < 0 ? pct : 0) + '%';
                readoutEl.textContent = v.toFixed(2);
            }

            // --- trim: applied by this page to the wheel commands it sends (see dtps_teleop.js)
            function updateTrimLabel() {
                var v = parseFloat(trim.value);
                if (!isFinite(v)) v = 0;
                trimVal.textContent = (v >= 0 ? '+' : '') + v.toFixed(2);
            }

            function applyTrim() {
                updateTrimLabel();
                var v = Math.max(-0.2, Math.min(0.2, parseFloat(trim.value) || 0));
                teleop.trim = v;
                try { window.localStorage.setItem(trimStorageKey, String(v)); } catch (err) {}
            }

            function nudgeTrim(delta) {
                var v = parseFloat(trim.value) || 0;
                v = Math.max(-0.2, Math.min(0.2, Math.round((v + delta) * 100) / 100));
                trim.value = String(v);
                applyTrim();
            }

            // the stored trim wins, otherwise the one of the robot's kinematics calibration
            var storedTrim = null;
            try { storedTrim = window.localStorage.getItem(trimStorageKey); } catch (err) {}
            if (storedTrim !== null && isFinite(parseFloat(storedTrim))) {
                trim.value = String(Math.max(-0.2, Math.min(0.2, parseFloat(storedTrim))));
                applyTrim();
            } else {
                RobotCalibration.load(robotName).then(function (calibration) {
                    if (teleop.trim !== null) return;  // changed by the user meanwhile
                    trim.value = String(Math.max(-0.2, Math.min(0.2, Number(calibration.trim) || 0)));
                    updateTrimLabel();
                });
            }

            // --- sensors
            var sensorSubs = [
                dtps.subscribe('sensor/imu/base/all', function (msg) {
                    var acc = (msg && msg.linear_acceleration) || {};
                    var ax = Number(acc.x) || 0;
                    var ay = Number(acc.y) || 0;
                    var radius = Math.min(Math.sqrt(ax * ax + ay * ay), 9.81);
                    var angle = Math.atan2(ay, ax);
                    var x = radius * Math.cos(angle);
                    var y = radius * Math.sin(angle);
                    imuDot.style.left = (37.5 * x / 9.81 + 50) + '%';
                    imuDot.style.bottom = (37.5 * y / 9.81 + 50) + '%';
                    imuReadout.textContent = (radius / 9.81).toFixed(2) + ' g';
                }, { maxHz: 10 }),
                dtps.subscribe('sensor/time_of_flight/front_center/range', function (msg) {
                    var range = (msg && msg.data !== null && msg.data !== undefined) ? Number(msg.data) : NaN;
                    if (!isFinite(range) || range < 0) {
                        // out of range
                        tofReadout.textContent = '— cm';
                        tofFill.style.width = '100%';
                        tofFill.style.height = '100%';
                        return;
                    }
                    var scale = Math.max(0.12, Math.min(1, range / tofMaxM));
                    var pct = (scale * 100).toFixed(1) + '%';
                    tofFill.style.width = pct;
                    tofFill.style.height = pct;
                    tofReadout.textContent = (range * 100).toFixed(0) + ' cm';
                }, { maxHz: 10 }),
                dtps.subscribe('actuator/wheels/base/pwm_executed', function (msg) {
                    setWheelBar(leftWheelPos, leftWheelNeg, leftWheelReadout, msg && msg.left);
                    setWheelBar(rightWheelPos, rightWheelNeg, rightWheelReadout, msg && msg.right);
                }, { maxHz: 10 })
            ];

            // --- input
            function onKey(e, down) {
                var code = e.keyCode;
                var tag = (e.target && e.target.tagName) ? e.target.tagName.toLowerCase() : '';

                // E-stop must work while a range slider (speed / trim) has focus.
                if (code === Keys.E) {
                    if (down) {
                        e.preventDefault();
                        toggleEstop();
                    }
                    return;
                }
                if (tag === 'input' || tag === 'textarea' || tag === 'select') return;
                if (code === Keys.C && down) {
                    e.preventDefault();
                    nudgeTrim(-0.01);
                    return;
                }
                if (code === Keys.V && down) {
                    e.preventDefault();
                    nudgeTrim(0.01);
                    return;
                }

                if (!driving()) return;
                var handled = true;
                if (code === Keys.SPACE) {
                    if (down) stopAll();
                } else if (code === Keys.UP || code === Keys.W) {
                    pressed.up = down;
                } else if (code === Keys.DOWN || code === Keys.S) {
                    pressed.down = down;
                } else if (code === Keys.LEFT || code === Keys.A) {
                    pressed.left = down;
                } else if (code === Keys.RIGHT || code === Keys.D) {
                    pressed.right = down;
                } else {
                    handled = false;
                }
                if (handled) {
                    e.preventDefault();
                    syncButtons();
                    updateTarget();
                }
            }

            Array.prototype.forEach.call(buttons, function (btn) {
                var dir = btn.getAttribute('data-dir');
                function set(down, ev) {
                    if (!driving()) return;
                    if (ev) {
                        ev.preventDefault();
                        ev.stopPropagation();
                    }
                    pressed[dir] = down;
                    if (down && btn.setPointerCapture && ev && ev.pointerId != null) {
                        try { btn.setPointerCapture(ev.pointerId); } catch (err) {}
                    }
                    syncButtons();
                    updateTarget();
                }
                btn.addEventListener('pointerdown', function (ev) { set(true, ev); });
                btn.addEventListener('pointerup', function (ev) { set(false, ev); });
                btn.addEventListener('pointercancel', function (ev) { set(false, ev); });
                btn.addEventListener('lostpointercapture', function () {
                    if (pressed[dir]) {
                        pressed[dir] = false;
                        syncButtons();
                        updateTarget();
                    }
                });
            });

            if (estopBtn) {
                estopBtn.addEventListener('click', function (ev) {
                    ev.preventDefault();
                    ev.stopPropagation();
                    toggleEstop();
                });
            }

            enable.addEventListener('change', function () {
                if (!enable.checked) {
                    armed = false;
                    box.classList.add('is-disabled');
                    stopAll();
                    teleop.release();
                    return;
                }
                if (teleop.estopped) {
                    enable.checked = false;
                    return;
                }
                // taking over disables the autopilot; driving starts only once the robot acknowledged it
                enable.disabled = true;
                teleop.takeover().then(function () {
                    armed = true;
                    box.classList.remove('is-disabled');
                    box.focus();
                }).catch(function (error) {
                    console.warn('Takeover failed: ', error);
                    enable.checked = false;
                    setStatus('Takeover failed: switchboard unreachable', 'is-estop');
                }).then(function () {
                    enable.disabled = false;
                });
            });

            speed.addEventListener('input', function () {
                var value = parseFloat(speed.value) || 0.7;
                teleop.speed = value;
                var pct = Math.round((value - 0.2) / (1 - 0.2) * 100);
                speedVal.textContent = Math.max(0, Math.min(100, pct)) + '%';
                updateTarget();
            });
            speed.dispatchEvent(new Event('input'));

            trim.addEventListener('input', applyTrim);
            trim.addEventListener('change', applyTrim);
            updateTrimLabel();

            function keyDown(e) { onKey(e, true); }
            function keyUp(e) { onKey(e, false); }
            function onBlur() { if (armed) stopAll(); }
            window.addEventListener('keydown', keyDown, true);
            window.addEventListener('keyup', keyUp, true);
            window.addEventListener('blur', onBlur);

            box.classList.add('is-disabled');

            // the block was disposed: stop the robot and release everything
            DTPS.onRemoved(root, function () {
                window.removeEventListener('keydown', keyDown, true);
                window.removeEventListener('keyup', keyUp, true);
                window.removeEventListener('blur', onBlur);
                sensorSubs.forEach(function (sub) { sub.close(); });
                teleop.close();
            });
        })();
        </script>
        <?php endif; ?>
        <?php
    }
}//Duckiebot_DTPS_KeyboardController
?>
