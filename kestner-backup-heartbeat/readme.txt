=== Kestner.IT Backup Heartbeat ===
Contributors: kestnerit
Tags: backup, monitoring, updraftplus, heartbeat, uptime kuma
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Tells your monitoring that an UpdraftPlus backup really happened, separately for database and files.

== Description ==

A backup that fails can send an e-mail. A backup that never starts, hangs, or cannot send mail says nothing. This plugin turns that around: after each successful UpdraftPlus backup to a remote storage, the website calls a push URL of your monitoring. When the call stays away, the monitoring raises the alarm.

It is meant for people who run WordPress websites for others and already use a monitoring with push (heartbeat) monitors. It is designed for the push monitors of Uptime Kuma. Another service that accepts a plain `https` request should work, but is not tested.

You need:

* UpdraftPlus (free or Premium) with a remote storage.
* One push monitor for the database and one for the files.

It does **not** report incremental runs, automatic backups before updates, local-only backups, uploads of an existing backup set, or migrations. It trusts the record of UpdraftPlus and does not replace a restore test. Any file part (plugins, themes, uploads, others) counts as a files backup.

This plugin comes without warranty and without promised support. Kestner.IT is not affiliated with UpdraftPlus or Uptime Kuma.

== Installation ==

1. Create the two push monitors. The grace period is the longest regular gap between two backups plus their runtime and a margin.
2. Upload the ZIP file of the newest release under Plugins, Add New Plugin, Upload Plugin, and activate it.
3. Open Settings, Backup Heartbeat, enter both push URLs, and save. In a multisite network the settings are on the main site.
4. Run a database backup and a files backup with remote storage. The page shows both heartbeats.

== Frequently Asked Questions ==

= Where are the push URLs stored? =

In the database of the website. The page never shows them again. They are part of database backups and copies, and an administrator can read them through code or the database.

= What happens on a staging copy? =

The settings are bound to the address of the website. A copy with another address sends nothing and says so on the settings page.

= How do updates arrive? =

WordPress shows new releases of the public repository like other updates and never installs them automatically. Other tools still can, so keep this plugin out of their automatic updates.

== Changelog ==

= 2.0.0 =

* First release as a plugin with a settings page. It replaces the earlier must-use file.
