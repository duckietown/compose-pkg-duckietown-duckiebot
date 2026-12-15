<?php
use \system\classes\Core;
use \system\classes\Configuration;
use \system\classes\Database;
use \system\packages\duckietown_duckiebot\Duckiebot;
?>

<span class="robot-muted" style="display:flex; align-items:center; justify-content:flex-end; gap:8px;">Take over
  <input type="checkbox"
      data-toggle="toggle"
      data-onstyle="primary"
      data-offstyle="warning"
      data-class="fast"
      data-size="small"
      name="vehicle_driving_mode_toggle"
      id="vehicle_driving_mode_toggle">
</span>

<?php
$output_commands_hz = 10.0;
$vehicle_name = Duckiebot::getDuckiebotName();
?>

<script src="<?php echo Core::getJSscriptURL('cbor.min.js', 'duckietown_duckiebot'); ?>"></script>
<script src="<?php echo Core::getJSscriptURL('dtps_client.js', 'duckietown_duckiebot'); ?>"></script>
<script src="<?php echo Core::getJSscriptURL('robot_calibration.js', 'duckietown_duckiebot'); ?>"></script>
<script src="<?php echo Core::getJSscriptURL('dtps_teleop.js', 'duckietown_duckiebot'); ?>"></script>

<script type="text/javascript">

  // The robot is driven over DTPS through the shared teleop engine (js/dtps_teleop.js): wheel PWM
  // commands go straight to the wheels driver, in order, and taking over waits for the robot to
  // acknowledge that the autopilot is off. No ROS stack is needed.
  window.mission_control_teleop = DTPSTeleop.create(<?php echo json_encode($vehicle_name) ?>, {
    hz: <?php echo intval($output_commands_hz) ?>,
    onStatus: function (status, text) {
      if (status === 'driving') {
        $('#vehicle_driving_mode_status').html('Manual');
      } else if (status === 'wait') {
        $('#vehicle_driving_mode_status').html(text);
      } else {
        // released, or stopped by the robot (e-stop): the autopilot is not restored automatically
        $('#vehicle_driving_mode_status').html(text);
        if ($('#vehicle_driving_mode_toggle').prop('checked')) {
          // the change handler below releases again: harmless, the engine is already disarmed
          $('#vehicle_driving_mode_toggle').bootstrapToggle('off');
        }
        document.documentElement.classList.remove('dt-manual-drive');
      }
    }
  });
  window.mission_control_teleop.speed = 1.0;

  // define the list of keys that can be used to drive the vehicle
  window.mission_control_Keys = {
    SPACE: 32,
    UP_ARROW: 38,
    LEFT_ARROW: 37,
    DOWN_ARROW: 40,
    RIGHT_ARROW: 39,
    W: 87,
    A: 65,
    S: 83,
    D: 68,
  };

  // define buffer of pressed keys
  window.mission_control_keyMap = {};
  // set all the keys to False (i.e., not-pressed)
  for (let item in window.mission_control_Keys) {
    if (isNaN(Number(item))) {
      window.mission_control_keyMap[window.mission_control_Keys[item]] = false;
    }
  }

  // capture keyboard events (and update buffer accordingly)
  function key_cb(e){
    if (!window.mission_control_teleop.armed)
      return;
    // space and arrow keys
    if([32, 37, 38, 39, 40].indexOf(e.keyCode) > -1) {
      e.preventDefault();
      window.mission_control_keyMap[e.keyCode] = e.type == "keydown";
      update_command();
    }
  }//key_cb

  // turn the key_map into the teleop target (the engine streams the wheel commands)
  function update_command(){
    let keys = window.mission_control_Keys;
    let key_map = window.mission_control_keyMap;
    let v_val = Math.min(key_map[keys.UP_ARROW] + key_map[keys.W], 1) - Math.min(key_map[keys.DOWN_ARROW] + key_map[keys.S], 1);
    let omega_val = Math.min(key_map[keys.LEFT_ARROW] + key_map[keys.A], 1) - Math.min(key_map[keys.RIGHT_ARROW] + key_map[keys.D], 1);
    window.mission_control_teleop.drive(v_val, omega_val);
  }//update_command

  $(document).ready(function() {
    // attach listeners to key events
    window.addEventListener("keyup", key_cb, false);
    window.addEventListener("keydown", key_cb, false);
    window.addEventListener("blur", function () {
      for (let key in window.mission_control_keyMap) window.mission_control_keyMap[key] = false;
      update_command();
    });
  });

  $('#vehicle_driving_mode_toggle').change(function(){
    if ($(this).prop('checked')){
      // taking over disables the autopilot (e.g. stops lane following); driving starts once the
      // robot acknowledged it
      $('#vehicle_driving_mode_status').html('Taking over…');
      window.mission_control_teleop.takeover().then(function () {
        document.documentElement.classList.add('dt-manual-drive');
      }).catch(function (error) {
        console.warn('Takeover failed: ', error);
        $('#vehicle_driving_mode_status').html('Takeover failed');
        $('#vehicle_driving_mode_toggle').bootstrapToggle('off');
      });
    }else{
      // release the wheels; the status reads "Stopped": the autopilot stays off
      for (let key in window.mission_control_keyMap) window.mission_control_keyMap[key] = false;
      window.mission_control_teleop.release();
    }
  });

</script>