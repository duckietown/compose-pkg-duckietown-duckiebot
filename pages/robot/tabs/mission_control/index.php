<?php
/**
 * Mission Control tab - status bar / bridge pill chrome polish.
 * Grid fills the content pane so 8-column blocks (camera) span the row.
 *
 * The default Duckiebot mission only uses `Duckiebot_DTPS_*` blocks, which read the robot's
 * DTPS switchboard directly: no ROS stack (or rosbridge) is needed. Missions made of ROS blocks
 * keep working through rosbridge.
 */
use \system\classes\Core;
use \system\classes\Database;
use \system\packages\ros\ROS;
use \system\packages\duckietown_duckiebot\Duckiebot;
?>


<script src="<?php echo Core::getJSscriptURL('jquery-ui-1.11.1.js'); ?>"></script>
<script src="<?php echo Core::getJSscriptURL('packery.pkgd.min.js'); ?>"></script>
<script src="<?php echo Core::getJSscriptURL('draggabilly.pkgd.min.js'); ?>"></script>


<?php
$robot_type = Duckiebot::getRobotType();
$robot_type = (strlen($robot_type) < 2)? "duckiebot" : $robot_type;
$mission_db = "duckietown_{$robot_type}_missions";
$mission_db_package = "data";
$mission_name = (isset($_GET['mission']) && strlen(trim($_GET['mission'])) > 0)? trim($_GET['mission']) : null;
$vehicle_name = Duckiebot::getDuckiebotName();
$grid_id = "vehicle-mission-control-grid";
$missions_regex = "/^(?!__).*/";

// define parameters for the mission control grid
$sizes = [ // allowed block sizes
  [1,2],
  [1,3],
  [2,2],
  [2,4],
  [2,5],
  [2,8],
  [3,8],
  [4,4],
  [4,8],
  [4,5],
  [5,5],
  [6,8]
];

// open DB of missions
$db = new Database($mission_db_package, $mission_db, $missions_regex);

// The packaged default mission is copied into the missions database (a persistent volume) only
// when the database is first created, so robots updated from an older release keep the old,
// ROS-based default mission. Replace it with the current (DTPS-based) one, but only if it is
// still identical to one of the previously packaged defaults, i.e., never touch user changes.
if ($robot_type == "duckiebot" && $db->key_exists("default")) {
  $_pkg_dir = Core::getPackageRootDir("duckietown_duckiebot");
  $_current_default_file = join_path($_pkg_dir, "data", "private", "default_missions", $mission_db, "default.json");
  $_legacy_default_files = glob(join_path($_pkg_dir, "data", "private", "legacy_default_missions", "default.*.json"));
  $_stored = $db->read("default");
  $_current = json_decode(@file_get_contents($_current_default_file), true);
  if ($_stored["success"] && is_array($_current) && isset($_current["_data"]["blocks"])) {
    foreach ($_legacy_default_files as $_legacy_file) {
      $_legacy = json_decode(@file_get_contents($_legacy_file), true);
      // loose comparison: same keys and values, regardless of key order
      if (isset($_legacy["_data"]["blocks"]) && $_stored["data"]["blocks"] == $_legacy["_data"]["blocks"]) {
        $_res = $db->write("default", $_current["_data"]);
        if (!$_res["success"]) {
          error_log("Could not update the default mission: " . json_encode($_res["data"]));
        }
        break;
      }
    }
  }
}

// open load modal if no mission was given
if ($db->size() > 0 && is_null($mission_name)) {
  $mission_name = null;
  // no mission given
  // 1. check if there is only one available
  if ($db->size() == 1){
    $missions = $db->list_keys();
    $mission_name = $missions[0];
  }else{
    // 2. try to open the last opened mission
    if (isset($_SESSION['_VEHICLE_LAST_MISSION'])) {
      $mission = $_SESSION['_VEHICLE_LAST_MISSION'];
      if ($db->key_exists($mission)) {
        $mission_name = $mission;
      }
    }
    // 3. open the load modal if there is at least one mission available
    if (is_null($mission_name)) {
      ?>
      <script type="text/javascript">
      $(document).ready(function(){
        $('#mission-control-load-modal').modal('show');
      });
      </script>
      <?php
    }
  }
}

// create mission tools (modals + JS). render_toolbar() exists only on the
// compose branch that added the shared status-bar chrome. Without it, the
// constructor still emits the toolbar and this page must not call the method.
$defer_toolbar = method_exists('MissionControlMenu', 'render_toolbar');
if ($defer_toolbar) {
  $mc_menu = new MissionControlMenu(
    $grid_id,
    'left',
    $mission_db_package,
    $mission_db,
    $mission_name,
    $missions_regex,
    true
  );
} else {
  $mc_menu = new MissionControlMenu(
    $grid_id,
    'left',
    $mission_db_package,
    $mission_db,
    $mission_name,
    $missions_regex
  );
}


$load_mission = true;
// check if the mission exists
if ($db->size() == 0){
  echo sprintf('<p class="robot-empty-state">%s</p>', "No missions available!");
  $load_mission = false;
} elseif (is_null($mission_name) || !$db->key_exists($mission_name)) {
  $message = is_null($mission_name)? "No mission loaded!" : "Mission '$mission_name' not found!";
  echo sprintf('<p class="robot-empty-state">%s</p>', htmlspecialchars($message));
  $load_mission = false;
}
$mission_control_grid = ['blocks' => []];
$is_duckiebot_mission = ($robot_type === 'duckiebot');
if ($load_mission) {
  // Duckiebot-only renderers (teleop / signed Twist2D / LED). Other robot
  // types (duckiedrone, traffic_light, watchtower) must not load these.
  if ($is_duckiebot_mission) {
    $pkg_blocks_dir = join_path(
      Core::getPackageRootDir('duckietown_duckiebot'),
      'modules',
      'renderers',
      'blocks'
    );
    foreach ([
      'Duckiebot_KeyboardController.php',
      'Duckiebot_Twist2DStamped.php',
      'Duckiebot_LEDController.php',
      'Duckiebot_DTPS_Camera.php',
      'Duckiebot_DTPS_KeyboardController.php',
      'Duckiebot_DTPS_LEDController.php',
      'Duckiebot_DTPS_Speed.php',
      'Duckiebot_DTPS_WheelsPWM.php',
    ] as $renderer_file) {
      $renderer_path = join_path($pkg_blocks_dir, $renderer_file);
      if (is_string($renderer_path) && file_exists($renderer_path)) {
        require_once $renderer_path;
      }
    }
  }
  // read mission details
  $res = $db->read($mission_name);
  if( !$res['success'] ){
    Core::throwError($res['data']);
  }
  $mission_control_grid = $res['data'];
  if (!isset($mission_control_grid['blocks']) || !is_array($mission_control_grid['blocks'])) {
    $mission_control_grid['blocks'] = [];
  }

  if ($is_duckiebot_mission) {
    // Stock Twist2D gauges use undefined chartColors.white and a broken
    // Math.sign(Math.abs(v)) path; remap to the fixed Duckiebot renderer.
    // Fresh container volumes can also revive pre-signed defaults with
    // allow_negative=false — force signed mode for these velocity gauges.
    for ($i = 0; $i < count($mission_control_grid['blocks']); $i++) {
      $renderer = $mission_control_grid['blocks'][$i]['renderer'] ?? '';
      if ($renderer === 'DuckietownMsgs_Twist2DStamped' || $renderer === 'Duckiebot_Twist2DStamped') {
        $mission_control_grid['blocks'][$i]['renderer'] = 'Duckiebot_Twist2DStamped';
        if (!isset($mission_control_grid['blocks'][$i]['args']) || !is_array($mission_control_grid['blocks'][$i]['args'])) {
          $mission_control_grid['blocks'][$i]['args'] = [];
        }
        $mission_control_grid['blocks'][$i]['args']['allow_negative'] = true;
      }
    }
    // Stale mission DBs (pre-teleop defaults) omit the on-page controller.
    // Always surface it so teleop is available without re-running post_update.
    // The DTPS blocks are injected (they work with or without a ROS stack);
    // missions that already carry the ROS versions are left alone.
    $has_keyboard_controller = false;
    $has_led_controller = false;
    foreach ($mission_control_grid['blocks'] as $block) {
      $renderer = $block['renderer'] ?? '';
      if ($renderer === 'Duckiebot_KeyboardController' || $renderer === 'Duckiebot_DTPS_KeyboardController') {
        $has_keyboard_controller = true;
      }
      if ($renderer === 'Duckiebot_LEDController' || $renderer === 'Duckiebot_DTPS_LEDController') {
        $has_led_controller = true;
      }
    }
    $camera_renderers = ['SensorMsgs_CompressedImage', 'Duckiebot_DTPS_Camera'];
    if (!$has_keyboard_controller) {
      $kc_block = [
        'shape' => ['rows' => 3, 'cols' => 8],
        'renderer' => 'Duckiebot_DTPS_KeyboardController',
        'title' => 'Keyboard Controller',
        'subtitle' => 'WASD / D-pad · IMU · ToF · wheels',
        'args' => [
          'hz' => 20,
        ],
      ];
      $insert_at = count($mission_control_grid['blocks']);
      foreach ($mission_control_grid['blocks'] as $i => $block) {
        if (in_array($block['renderer'] ?? '', $camera_renderers)) {
          $insert_at = $i + 1;
          break;
        }
      }
      array_splice($mission_control_grid['blocks'], $insert_at, 0, [$kc_block]);
    }
    // Always surface LED colour control without requiring post_update.
    if (!$has_led_controller) {
      $led_block = [
        'shape' => ['rows' => 2, 'cols' => 8],
        'renderer' => 'Duckiebot_DTPS_LEDController',
        'title' => 'LED Colours',
        'subtitle' => 'Front / back · presets · live publish',
        'args' => [],
      ];
      $insert_at = count($mission_control_grid['blocks']);
      foreach ($mission_control_grid['blocks'] as $i => $block) {
        $renderer = $block['renderer'] ?? '';
        if ($renderer === 'Duckiebot_KeyboardController' || $renderer === 'Duckiebot_DTPS_KeyboardController') {
          $insert_at = $i + 1;
          break;
        }
      }
      array_splice($mission_control_grid['blocks'], $insert_at, 0, [$led_block]);
    }
  } else {
    // Drop duckiebot-only blocks if a prior buggy inject saved them into
    // drone / traffic-light / watchtower mission DBs.
    $mission_control_grid['blocks'] = array_values(array_filter(
      $mission_control_grid['blocks'],
      function ($block) {
        $renderer = $block['renderer'] ?? '';
        return $renderer !== 'Duckiebot_KeyboardController'
          && $renderer !== 'Duckiebot_LEDController'
          && $renderer !== 'Duckiebot_Twist2DStamped'
          && strpos($renderer, 'Duckiebot_DTPS_') !== 0;
      }
    ));
  }
  // if we were able to load the mission, store it as 'last opened'
  $_SESSION['_VEHICLE_LAST_MISSION'] = $mission_name;
}

// blocks named `Duckiebot_DTPS_*` read the robot's DTPS switchboard, all others use rosbridge
$is_dtps_block = function ($block) {
  return strpos($block['renderer'] ?? '', 'Duckiebot_DTPS_') === 0;
};
$uses_ros = false;
$is_multi_robot_mission = false;
$robots = [];
for ($i = 0; $i < count($mission_control_grid['blocks']); $i++) {
  if ($is_dtps_block($mission_control_grid['blocks'][$i])) {
    continue;
  }
  $uses_ros = true;
  if (empty($mission_control_grid['blocks'][$i]['args']['ros_hostname'])) {
    $mission_control_grid['blocks'][$i]['args']['ros_hostname'] = Duckiebot::getBrowserRobotHostname();
  }
  $args = $mission_control_grid['blocks'][$i]['args'];
  $ros_hostname = null;
  if (array_key_exists('ros_hostname', $args)) {
    $ros_hostname = $args['ros_hostname'];
  }
  $ros_hostname = ROS::sanitize_hostname($ros_hostname);
  array_push($robots, $ros_hostname);
}
$is_multi_robot_mission = count(array_unique($robots)) > 1;
?>

<?php
$_vehicle = ($is_multi_robot_mission)? 'Multi-robots' : $vehicle_name;
$_bridge_status = ($is_multi_robot_mission)?
  '<i class="fa fa-square"></i> Multi-bridge' : '<i class="fa fa-spinner fa-pulse"></i> Connecting…';
?>
<div class="robot-status-bar">
  <div class="robot-status-bar-item">
    <i class="fa fa-car" aria-hidden="true"></i>
    <strong><?php echo htmlspecialchars($_vehicle) ?></strong>
  </div>
  <div class="robot-status-bar-item">
    Mission <strong><?php echo is_null($mission_name)? '(none)' : htmlspecialchars($mission_name) ?></strong>
  </div>
  <div class="robot-status-bar-item">
    <span id="vehicle_bridge_status" class="robot-bridge-pill is-wait">
      <?php echo $_bridge_status ?>
    </span>
  </div>
  <div class="robot-status-bar-item robot-status-bar-tools">
    <?php
    if ($defer_toolbar) {
        $mc_menu->render_toolbar();
    }
    if ($is_duckiebot_mission) {
        $keyboard_controller_url = Duckiebot::getKeyboardControllerUrl();
    ?>
    <a class="robot-btn robot-btn-ghost robot-btn-sm"
       id="mission-control-keyboard-controller-btn"
       href="<?php echo htmlspecialchars($keyboard_controller_url) ?>"
       target="_blank"
       rel="noopener noreferrer"
       title="Open keyboard controller">
      <i class="fa fa-gamepad" aria-hidden="true"></i> Keyboard
    </a>
    <?php
    }
    new MissionControlConfiguration(
      $grid_id,
      $mission_db_package,
      $mission_db,
      $mission_name
    );
    ?>
  </div>
</div>

<?php
if ($load_mission) {
    // replace `~` with the vehicle name in the arg fields
    for ($i = 0; $i < count($mission_control_grid['blocks']); $i++) {
        foreach ($mission_control_grid['blocks'][$i]['args'] as $key => $value) {
            if (substr($value, 0, 1) === "~") {
                // replace `~` with `/vehicle_name`, or with empty string when
                // vehicle_name is unknown (e.g. dashboard accessed via
                // `localhost` or an IP). Without the guard, `'/' . null` would
                // leave a stray leading `/`, yielding topics like
                // `//mavros/imu/data` that rosbridge rejects.
                $replacement = !empty($vehicle_name) ? '/' . $vehicle_name : '';
                $value = str_replace('~', $replacement, $value);
                $mission_control_grid['blocks'][$i]['args'][$key] = $value;
            }
        }
    }

    // load mission options
    $opts = MissionControlConfiguration::get_options($mission_db_package, $mission_db, $mission_name);
    $max_cols = 1;
    foreach ($sizes as $sz) {
        $max_cols = max($max_cols, intval($sz[1]));
    }
    // Duckiebot blocks top out at 8 columns; Compose defaults to 10, which
    // left an empty strip beside the camera (8/10 of a 970px canvas).
    if (intval($opts['resolution']) > $max_cols) {
        $opts['resolution'] = $max_cols;
    }

    // create mission control grid
    $mission_control = new MissionControl(
        $grid_id,
        $sizes,
        $mission_control_grid['blocks']
    );
    ?>

    <style type="text/css">
      .robot-status-bar {
        max-width: none;
      }
      .robot-mission-grid-frame {
        max-width: none;
        width: 100%;
        margin: 0;
        padding: 4px 0 0;
      }
    </style>
    <div class="robot-mission-grid-frame">
        <?php
        // render mission control grid
        $mission_control->create($opts);
        ?>
    </div>
<?php
}
?>


<?php
$local_bridge_hosts = [];
foreach ([
    Duckiebot::getBrowserRobotHostname(),
    Duckiebot::getDuckiebotHostname(),
    Duckiebot::getDuckiebotName(),
] as $bridge_host) {
    if (!is_string($bridge_host)) {
        continue;
    }
    $bridge_host = strtolower(trim($bridge_host));
    if ($bridge_host === '') {
        continue;
    }
    $local_bridge_hosts[$bridge_host] = true;
    $bare = preg_replace('/\.local$/', '', $bridge_host);
    if ($bare !== '') {
        $local_bridge_hosts[$bare] = true;
        $local_bridge_hosts[$bare . '.local'] = true;
    }
}
// The status pill must listen on the same hostname the blocks connect with.
// A bare event follows the browser host (localhost) and never fires when the
// mission opens vedrone24.local.
$bridge_pill_events = [];
if ($uses_ros && !$is_multi_robot_mission) {
    $pill_hosts = array_values(array_unique(array_filter($robots, function ($host) {
        return is_string($host) && $host !== '';
    })));
    if (!$pill_hosts) {
        $pill_hosts = [null];
    }
    foreach ($pill_hosts as $pill_host) {
        $bridge_pill_events[] = [
            'connected' => is_null($pill_host)
                ? ROS::get_event(ROS::$ROSBRIDGE_CONNECTED)
                : ROS::get_event(ROS::$ROSBRIDGE_CONNECTED, $pill_host),
            'error' => is_null($pill_host)
                ? ROS::get_event(ROS::$ROSBRIDGE_ERROR)
                : ROS::get_event(ROS::$ROSBRIDGE_ERROR, $pill_host),
            'closed' => is_null($pill_host)
                ? ROS::get_event(ROS::$ROSBRIDGE_CLOSED)
                : ROS::get_event(ROS::$ROSBRIDGE_CLOSED, $pill_host),
        ];
    }
}
?>
<script src="<?php echo Core::getJSscriptURL('cbor.min.js', 'duckietown_duckiebot'); ?>"></script>
<script src="<?php echo Core::getJSscriptURL('dtps_client.js', 'duckietown_duckiebot'); ?>"></script>

<script type="text/javascript">
  // registry of the blocks' live charts; created right away (not on document ready) because blocks
  // that do not wait for a ROS connection (e.g., the DTPS ones) register in their own ready handlers,
  // which run before this one
  window.mission_control_page_blocks_data = window.mission_control_page_blocks_data || {};

  <?php if (!$uses_ros && !$is_multi_robot_mission) { ?>
  // the mission only uses DTPS blocks: show the status of the robot's DTPS switchboard
  DTPS.client(<?php echo json_encode($vehicle_name) ?>).index().then(function () {
    robot_set_bridge_status('ok', '<i class="fa fa-check-circle" aria-hidden="true"></i> Switchboard connected');
  }).catch(function (error) {
    console.log('Error connecting to the DTPS switchboard: ', error);
    robot_set_bridge_status('bad', '<i class="fa fa-times-circle" aria-hidden="true"></i> Switchboard error');
  });
  <?php } ?>

  // Desktop Chrome drops ws://hostname:9001 when this dashboard is the page
  // origin (for example :8081). Rewrite only those local URLs to /rosbridge.
  // device-proxy serves /dashboard/ and does not forward the websocket
  // upgrade, so that path keeps ws://host:9001. Remote ros_hostname targets
  // are never rewritten.
  (function () {
    if (!window.ROSLIB || !ROSLIB.Ros || ROSLIB.Ros.__sameOriginBridge) return;
    var Orig = ROSLIB.Ros;
    var localHosts = <?php echo json_encode(array_keys($local_bridge_hosts)) ?>;
    function isLocalBridge(url) {
      var match = String(url).match(/^wss?:\/\/([^\/:?#]+):9001(?:\/|$)/i);
      if (!match) return false;
      var host = match[1].toLowerCase();
      if (host === String(location.hostname || '').toLowerCase()) return true;
      if (host === 'localhost' || host === '127.0.0.1') return true;
      for (var i = 0; i < localHosts.length; i++) {
        if (host === String(localHosts[i]).toLowerCase()) return true;
      }
      return false;
    }
    function SameOriginRos(options) {
      options = options || {};
      var behindDashboardProxy = location.pathname.indexOf('/dashboard/') === 0;
      if (!behindDashboardProxy && typeof options.url === 'string' && isLocalBridge(options.url)) {
        var proto = location.protocol === 'https:' ? 'wss:' : 'ws:';
        options.url = proto + '//' + location.host + '/rosbridge';
      }
      return new Orig(options);
    }
    SameOriginRos.prototype = Orig.prototype;
    SameOriginRos.__sameOriginBridge = true;
    ROSLIB.Ros = SameOriginRos;
  })();

  var bridgePillEvents = <?php echo json_encode($bridge_pill_events) ?>;
  bridgePillEvents.forEach(function (ev) {
    $(document).on(ev.connected, function () {
      console.log('Connected to websocket server.');
      if (typeof robot_set_bridge_status === 'function') {
        robot_set_bridge_status('ok', '<i class="fa fa-check-circle" aria-hidden="true"></i> Bridge connected');
      } else {
        $('#vehicle_bridge_status').html(
          '<i class="fa fa-check-circle" aria-hidden="true"></i> Bridge: <strong>Connected</strong>'
        );
      }
    });
    $(document).on(ev.error, function (evt, error) {
      console.log('Error connecting to websocket server: ', error);
      if (typeof robot_set_bridge_status === 'function') {
        robot_set_bridge_status('bad', '<i class="fa fa-times-circle" aria-hidden="true"></i> Bridge error');
      } else {
        $('#vehicle_bridge_status').html(
          '<i class="fa fa-times-circle" aria-hidden="true"></i> Bridge: <strong>Error</strong>'
        );
      }
    });
    $(document).on(ev.closed, function () {
      console.log('Connection to websocket server closed.');
      if (typeof robot_set_bridge_status === 'function') {
        robot_set_bridge_status('bad', '<i class="fa fa-power-off" aria-hidden="true"></i> Bridge closed');
      } else {
        $('#vehicle_bridge_status').html(
          '<i class="fa fa-power-off" aria-hidden="true"></i> Bridge: <strong>Closed</strong>'
        );
      }
    });
  });

  $(window).on('MISSION_CONTROL_MENU_SAVE', function(evt, mission_name, mission_json){
    let base_url = "<?php echo Core::getAPIurl('data', 'set', ['database' => $mission_db]) ?>";
    let url = "{0}&key={1}".format(base_url, mission_name);
    // send data to server
    callAPI(
      url,
      true,           //successDialog
      false,          // reload
      function(){
        // reload mission
        $(window).trigger('MISSION_CONTROL_MENU_LOAD', [mission_name]);
      },              // funct
      false,          // silentMode
      false,          // suppressErrors
      undefined,      // errorFcn
      'POST',          // transportType
        {value: mission_json}
    );
  });

  $(window).on('MISSION_CONTROL_MENU_LOAD', function(evt, mission_name){
    let url = "<?php echo Core::getCurrentResourceURL()?>?mission={0}".format(mission_name);
    window.location = url;
  });

  $(window).on('MISSION_CONTROL_MENU_DELETE', function(evt, mission_name){
    let base_url = "<?php echo Core::getAPIurl('data', 'delete', ['database' => $mission_db]) ?>";
    let url = "{0}&key={1}".format(base_url, mission_name);
    // send data to server
    callAPI(
      url,
      true,           //successDialog
      false,          // reload
      function(){     // funct
        // reload page
        $(window).trigger('MISSION_CONTROL_MENU_LOAD', ['']);
      }
    );
  });

  $(window).on('MISSION_CONTROL_OPTIONS_SAVE', function(evt, mission_name, mission_options_json){
    let base_url = "<?php echo Core::getAPIurl('data', 'set', ['database' => $mission_db.'_opts']) ?>";
    let url = "{0}&key={1}&value={2}".format(base_url, mission_name, mission_options_json);
    // send data to server
    callAPI(
      url,
      true,           //successDialog
      false,          // reload
      function(){
        // reload mission
        $(window).trigger('MISSION_CONTROL_MENU_LOAD', [mission_name]);
      },              // funct
      false,          // silentMode
      false,          // suppressErrors
      undefined,      // errorFcn
      'POST'          // transportType
    );
  });
</script>
