## 1.6.1 (December 28, 2026)
  - Merge pull request #16 from duckietown/DTSW-7435-Calibrations-page-shows-error-next-to-Completed
  - fix(calibrations): show a backup list error under Cloud Backups

## 1.6.0 (December 15, 2026)
  - Merge pull request #13 from duckietown/DTSW-8491-dashboard-over-dtps
  - fix(teleop): do not report the initial status from the constructor
  - fix(mission-control): draw the DTPS speed gauge track and signed labels
  - feat(dashboard): read and drive the robot over DTPS instead of ROS

## 1.5.8 (November 24, 2026)
  - fix(DTSW-8240): address PR #15 review blockers for the robot UI redesign
  - fix(DTSW-8240): Read the Duckiedrone Overview battery from MAVROS.

## 1.5.7 (October 23, 2026)
  - feat(DTSW-8240): redesign the robot dashboard behind reversible feature flags, including Mission Control, Overview, teleop, and Wi-Fi status
  - add tools/keyboard_controller_auth.php so the dashboard can require a logged-in session for /keyboard-controller/
  - fix(DTSW-8240): gate mission guest ACL migration behind a one-shot sentinel (no per-request metadata rewrites)
  - fix(DTSW-8240): restore developer_mode on first setup; keep stats/config backup opt-in (off by default)
  - fix(DTSW-8240): remove unused Wi-Fi scan/connect helpers (wpa_wifi.py); status-only robot_wifi API
  - fix(DTSW-8240): harden NETWORK_BOOT json_encode against script-breaking SSIDs
  - release note: merge/tag this package as v1.5.7 before bumping dt-device-dashboard dependencies-compose.txt (and duckiedrone to v2.2.9); dashboard nginx auth_request needs keyboard_controller_auth.php

## 1.5.6 (October 23, 2026)
  - fix(robot): hide Architecture and Components tabs on DD24

## 1.5.5 (September 29, 2026)
  - Merge pull request #11 from duckietown/DTSW-8395-Expand-networking-support-for-robot-address-entry
  - feat: expand networking support by introducing getBrowserRobotHostname method
  - Merge pull request #9 from duckietown/fix/DTSW-7781-mission-control-empty-vehicle-name

## 1.5.4 (April 21, 2026)
  - fix(DTSW-7781): guard `~` substitution when vehicle_name is empty

## 1.5.3 (February 16, 2026)
  - Merge pull request #8 from duckietown/DTSW-7635-Update-Dashboard-for-DB26J-to-Enable-HW-Tests
  - feat: add support for DB26J and Nvidia Jetson Orin in robot settings

## 1.5.2 (August 25, 2025)
  - Merge pull request #7 from duckietown/DTSW-6865-Fix-the-linear-and-angular-velocity-panels-in-the-Dashboard
  - linear and angular speed block topics changed, and angular speed block no longer allows negative values
  - search/replace of DBR4 -> DBR

## 1.5.1 (August 05, 2023)
  - Merge pull request #6 from duckietown/DTSW-3742-calibration-tab-error
  - apply same to all get_api_url in this tab
  - Fix calibration API url formats

## 1.5.0 (June 19, 2023)
  - Merge pull request #4 from duckietown/feat-jsn-hwtst
  - use key field from dt-device-health for event
  - Merge pull request #5 from duckietown/feat-jsn-hwtst-api
  - minor
  - setup guest access on hardware test database
  - added read-from/write-to DB using REST API
  - use files api to create events file for backup (dt-device-online)
  - hardware test records with dashboard Database
  - renamed DB21R -> DBR4
  - text change
  - update api signature
  - add button and selection menu to download docker container logs
  - cleaned up get_api_url in robot tabs
  - restructued API urls in robot page and tabs
  - remove unused code and comments
  - use updated ros node log download API
  - Merge branch 'master' into feat-jsn-hwtst
  - add GUI to download current ROS Node log file
  - add mit license to lib
  - change desc to description
  - add support for live stream video
  - remove outdated service response parsing
  - remove commented
  - all component tests added, refactoring
  - Merge branch 'feat-jsn-hwtst' of https://github.com/duckietown/compose-pkg-duckietown-duckiebot into feat-jsn-hwtst
  - Add TODO and minor style
  - Informative layout and local storage of history
  - HW Test with local records
  - Fetch tests from health API, render in modal
  - fetch tests from components, render modal and results

## 1.4.24 (April 28, 2023)
  - components: added support for not detectable components; added support for wifi, wheel encoder, button, LEDs;

## 1.4.23 (April 22, 2023)
  - added icon for WIRELESS_ADAPTER hw component

## 1.4.22 (April 22, 2023)
  - DTSW-2180 - added GPU plots

## 1.4.21 (April 07, 2023)
  - removed ToC step

## 1.4.20 (March 07, 2023)
  - Bump version to 1.4.19.
  - Merge remote-tracking branch 'origin/master'
  - Bump version to 1.4.19.
  - re-enabled software tab
  - Bump version to 1.4.15.
  - minor
  - Bump version to 1.4.14.
  - implemented hostname update in first setup tab

## 1.4.19 (March 07, 2023)
  - Merge remote-tracking branch 'origin/master'
  - Bump version to 1.4.15.
  - minor
  - Bump version to 1.4.14.
  - implemented hostname update in first setup tab

## 1.4.18 (July 13, 2022)
- added "accelerometer" calibration to calibrations tab

## 1.4.17 (July 12, 2022)
- added FLIGHT_CONTROLLER to list of modules

## 1.4.16 (July 11, 2022)
- revert versions
- Bump version to 1.4.15.
- minor
- Bump version to 1.4.14.
- implemented hostname update in first setup tab

## 1.4.15 (July 09, 2022)
  - minor

## 1.4.14 (July 09, 2022)
  - implemented hostname update in first setup tab

## 1.4.13 (July 07, 2022)
  - bug fix

## 1.4.12 (July 07, 2022)
  - added support for DD21

## 1.4.11 (July 07, 2022)
  - added Duckiebot::setDuckiebotHostname

## 1.4.10 (July 06, 2022)
  - added watchtower missions
  - separating default missions by robot type
  - improved Software tab
  - added duckiebot hostname field in settings

## 1.4.9 (September 10, 2021)
  - bug fix in robot configuration retrieval from disk

## 1.4.8 (September 10, 2021)
  - added support for DB21J/R robots
  - Merge remote-tracking branch 'origin/master'
  - Bump version to 1.4.5.
  - added support for new robot hardware

## 1.4.7 (July 11, 2021)
  - Bump version to 1.4.6.
  - Bump version to 1.4.5.
  - added duckietown_ros as deps
  - Bump version to 1.4.6.
  - Merge tag 'v1.4.5'
  - disabled permissions setup at first launch
  - Bump version to 1.4.5.
  - added support for new robot hardware

## 1.4.6 (July 11, 2021)
  - Bump version to 1.4.5.
  - added duckietown_ros as deps
  - Bump version to 1.4.5.
  - added support for new robot hardware

## 1.4.5 (July 11, 2021)
  - added duckietown_ros as deps
  - Merge remote-tracking branch 'origin/master'
  - Bump version to 1.4.3.

## 1.4.4 (May 21, 2021)
  - Merge branch 'master' of github.com:afdaniele/compose-pkg-duckietown-duckiebot
  - Merge branch 'new'
  - added support for new robot types

## 1.4.3 (May 21, 2021)
  - improved components tab

## 1.4.2 (May 20, 2021)
  - fixed bug in calibrations tab

## 1.4.1 (May 20, 2021)
  - minor
  - minor

## 1.4.0 (May 20, 2021)
  - added 'calibrations' tab to robot page

## 1.3.0 (May 19, 2021)
  - minor
  - added components tab to robot page

## 1.2.5 (March 22, 2021)
  - pages/robot/info: now showing Duckietown Disk image version instead of JetPack's

## 1.2.4 (March 20, 2021)
  - now asking for confirmation before shutting down/rebooting the robot

## 1.2.3 (March 20, 2021)
  - deleted page "code"

## 1.2.2 (March 20, 2021)
  - now using new files-api /data/ endpoint

## 1.2.1 (March 20, 2021)
  - now using disk directly when saving/reading robot settings, was using files-api before

## 1.2.0 (March 19, 2021)
  - pages/robot: now passing the trigger signal (aka value) when calling the health-api
  - added `Shutdown` and `Reboot` buttons to robot's page
  - permissions set by default to TRUE in firt setup; automatically skip the fist 2 steps of first setup of compose;
  - now using new files-api endpoint (e.g., /data/<files>)
  - minor

## 1.1.1 (March 01, 2021)
  - removed "files" tab in Robot's page, now using elfinder as file manager
  - data permission rewording

## 1.1.0 (January 21, 2021)
  - bumped compose dependency version
  - added `first_setup` module to `duckietown_duckiebot` package
  - added robot_settings/set API endpoint
  - fixed integration of new health API output; added subpage Robot/Settings
  - fixed bug in Duckiebot.php
  - Duckiebot class is now using files-api to read/write from/to the robot
  - implemented setter for permission/settings/autolab parameters
  - improved robot/settings tab
  - added robot/settings tab

## 1.0.4 (September 24, 2020)
  - added page `desktop`
  - page:robot/software: now using code api v1.1+

## 1.0.3 (August 11, 2020)
  - added favicon

## 1.0.2 (August 05, 2020)
  - improved robot/files tab
  - minor

## 1.0.1 (August 03, 2020)
  - robot page: added software tab
  - increased minimum version of compose to v1.0.2
  - robot/info: replaced Swap usage with Battery status chart

## 1.0.0 (July 23, 2020)
  - architecture page now supports new theme
  - minor
  - minor

## 1.0.0-rc5 (July 21, 2020)
  - added compatibility data to metadata.json as per compose v1.0+ requirement
  - reformatted metadata.json
  - preparing transition to compose v1.0
  - fixed bug

## 1.0.0-rc4 (July 04, 2020)
  - added default mission
  - minor

## 1.0.0-rc3 (July 04, 2020)
  - fixed bug

## 1.0.0-rc2 (July 02, 2020)
  - cleared post_update

## 1.0.0-rc (July 02, 2020)
  - improved tab architecture in robot page
  - improved robot page
  - removed code-loader setup tab
  - added CPU frequency plot to health tab in robot page
  - removed ports from package configuration as we move towards device-proxy
  - improved robot page
  - updated port-update
  - minor
  - added devel version of robot page
  - removed mission control page
  - removed docker_host_root from configuration
  - minor
  - Merge remote-tracking branch 'origin/master'
  - added robot page
  - fixed bug with port in $_SERVER['HTTP_HOST']
  - updated path to databases to support new user-data
  - added support for multi-robot missions
  - Bump version to 0.2.1.
  - fixed bug

## 0.2.8 (October 07, 2019)
  - bug fixes

## 0.2.7 (October 04, 2019)
  - improved setup module

## 0.2.6 (October 01, 2019)
  - minor

## 0.2.5 (October 01, 2019)
  - added setup module
  - added device-loader configurable parameters

## 0.2.4 (September 23, 2019)


## 0.2.3 (September 23, 2019)


## 0.2.2 (September 23, 2019)
  - Bump version to 0.2.1.
  - fixed take over
  - Bump version to 0.2.1.
  - fixed bug

## 0.2.1 (September 23, 2019)
  - fixed take over

## 0.2 (June 04, 2019)
  - added Calibration module; minor
  - minor
  - minor

## 0.1.2 (April 24, 2019)
  - added auto-load and load-last to mission-control; added support for mission control menu
  - removed default mission from database, moved to post_install as public database using the package data

## 0.1.1 (April 21, 2019)
  - minor

## 0.1.0 (April 21, 2019)
  - added bump-version
  - added mission-control menu to mission-control page
  - moved getDuckiebotName to Duckiebot class
  - fixed race condition
  - added fall-back to http_host if duckiebot name is not set
  - mission-control can now be accessed only after login
  - minor
  - refactored code using ROS class
  - refactored code; moved stuff to duckietown/ros pkgs
  - renamed AIDO -> Duckietown
  - Update metadata.json
  - merged telemetry and drive into a single page
  - minor
  - added Drive page
  - added websocket settings to configuration file
  - updated dependencies
  - minor
  - added telemetry page
  - moved data to common package
  - first commit

