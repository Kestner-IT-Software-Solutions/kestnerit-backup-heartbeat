# Kestner.IT Backup Heartbeat

A WordPress plugin that tells your monitoring that an
[UpdraftPlus](https://wordpress.org/plugins/updraftplus/) backup really
happened, separately for database and files.

A backup that fails can send an e-mail. A backup that never starts, hangs, or
cannot send mail says nothing. This plugin turns that around: after each
successful backup to a remote storage, the website calls a push URL of your
monitoring. When the call stays away, the monitoring raises the alarm.

It is meant for people who run WordPress websites for others and already use a
monitoring with push (heartbeat) monitors. It is designed for the push monitors
of [Uptime Kuma](https://github.com/louislam/uptime-kuma). Another service that
accepts a plain `https` request should work, but is not tested.

No warranty and no promised support (GPL-2.0-or-later). Not affiliated with
UpdraftPlus or Uptime Kuma.

## Requirements

- WordPress 6.5 or newer, PHP 7.4 or newer
- UpdraftPlus (free or Premium) with a remote storage
- Two push monitors per website (database, files)

## Set up

1. Create the two push monitors. The grace period of each is the longest regular
   gap between two backups, plus their runtime and a margin. A database backup
   every 4 hours: about 6 hours. A full files backup every week: a bit more than
   7 days.
2. Download `kestner-backup-heartbeat-<version>.zip` from the
   [newest release](../../releases/latest) and upload it under *Plugins, Add New
   Plugin, Upload Plugin*. Activate it.
3. Open *Settings, Backup Heartbeat*, enter both push URLs, and save.
4. Run one database backup and one files backup with remote storage. The page
   shows both heartbeats and the monitors turn up.

In a multisite network the settings are on the main site, from which UpdraftPlus
backs up the network.

A push monitor is down until its first call. Connect its notifications after
the first heartbeat, or set it up together with the first backup.

## What is reported

A heartbeat is sent only when all of this holds:

- UpdraftPlus counts no error,
- it is a new backup job (not an incremental run, not the upload of an existing
  set),
- the job has a remote storage (not local only, not e-mail, not a migration),
- it is not the automatic backup before an update,
- the website address is the one the settings were saved for.

## What it does not see

- **Incremental runs.** A run without changed files ends without any upload, and
  daily increments would hide a failing full backup. With weekly full files
  backups, the files monitor is therefore weekly.
- **Which files.** Any file part counts (plugins, themes, uploads, others, ...).
  A job that backs up only one of them keeps the files monitor up.
- **The plugin trusts the record of UpdraftPlus.** It does not look at the remote
  storage. A local backup file that disappears between a failed upload and the
  retry can be skipped by UpdraftPlus without an error.
- UpdraftPlus does not carry errors over to a resumed attempt. An error in an
  earlier attempt followed by a clean resumption can count as success. Keep the
  UpdraftPlus error e-mail as second signal.
- A push that does not reach the monitoring is not repeated. That is a false
  alarm, not a missed one.
- It reports what UpdraftPlus says. It does not replace a restore test.

## Security

- The push URLs are stored in the database of the website. The settings page
  never shows them again. They are part of database backups and copies, and an
  administrator can read them through code or the database. Whoever knows a URL
  can fake the heartbeat of that website, nothing else.
- The settings are bound to the website address, so a staging copy with another
  address sends nothing.
- Updates come from the releases of this repository and are built by CI.
  Published releases cannot be changed. WordPress never installs them
  automatically; other tools still can, so keep this plugin out of the automatic
  updates of MainWP or `wp plugin update --all` jobs.
- The update check asks GitHub and does not send the website address. Downloading
  an update does, as WordPress does with any download.
- Report a vulnerability through [private reporting](SECURITY.md), not in an
  issue.

## Update and removal

WordPress shows a new release like any other update; start it by hand.
Deactivating stops the heartbeats, so the monitors raise the alarm. Deleting the
plugin in wp-admin removes what it stored; pause or delete the two monitors.

## Moving from the must-use version

Before version 2.0.0 the plugin was a single file in `mu-plugins`.

1. Install and configure this plugin as above, with the same two push URLs.
2. Delete `wp-content/mu-plugins/kestner-backup-heartbeat.php`.
3. Remove the lines that load `kestner-backup-heartbeat-config.php` (or the
   `KESTNER_BACKUP_HEARTBEAT_*` definitions) from `wp-config.php`, and delete
   that configuration file.

While both are installed, each successful run is reported twice and the settings
page says so.

## Tested with new versions

Every week CI installs the newest WordPress and the newest free UpdraftPlus and
runs the behaviour tests and real backups to an FTP server: database and files
successfully, and a failing upload including its retry. `Tested up to` is raised only after such a run.
UpdraftPlus Premium cannot be part of public CI; after larger Premium updates,
check a real website.

## Development

```bash
composer install && vendor/bin/phpcs   # coding standards
scripts/build.sh                       # installable ZIP in dist/
```

The behaviour tests run inside WordPress; see
[`.github/workflows/ci.yml`](.github/workflows/ci.yml). A release is a `v*` tag
on `main`, set by a maintainer.
