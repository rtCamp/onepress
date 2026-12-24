# OneLogs - Setup Guide

This guide will walk you through the steps to set up OneLogs for your WordPress site network, including plugin installation and connecting your brand sites to the governing site.

## Prerequisites

- WordPress 6.9 or later, and PHP 8.2 or later.
- The [Stream](https://wordpress.org/plugins/stream/) plugin, installed and active on every site.
- Multiple WordPress sites, either as a WordPress multisite network or multiple standalone installations.
- Administrator access to the network and individual sites.

## Installation

1. Download the [latest OneLogs plugin zip](https://github.com/rtCamp/onepress/releases/download/stable/onelogs.zip) and install it on the governing site and brand sites.
2. Activate the plugin.
   For **multisite installations**, make sure to `Network Activate` the plugin.

Stored API keys are encrypted with a key derived from your WordPress salts, so rotating the salts empties them. To keep them when you rotate salts, define `ONEPRESS_ENCRYPTION_KEY` and `ONEPRESS_ENCRYPTION_SALT` in `wp-config.php`. Define them before you add any keys, or enter the keys again after you do.

## Setting Up OneLogs

1. From the `OneLogs > Settings` page, set the Site Type to either 'Governing Site' or 'Brand Site'. This is a one-time selection.
   - **Governing Site:** The central site that shows the logs of every connected site. There should be only one governing site in the network.
   - **Brand Site:** The individual sites that will be connected to the governing site.
2. On the brand site, navigate to `OneLogs > Settings` to get the API key.
3. On the governing site, navigate to `OneLogs > Settings`, and add the brand site by entering the Site Name, Site URL and the API Key obtained from the brand site.

The logs are then available on each site under `OneLogs > Logs`.

If the governing site reports that a brand site's API key is missing or was rejected:

> Copy the key from the brand site's OneLogs settings, then edit the site under Brand Sites and paste it in.

## Moving from 1.0.x

Version 2.0.0 changes how sites connect, so every brand site has to be connected again. Existing logs aren't affected.

1. Update OneLogs on every site.
2. On each brand site, go to `OneLogs > Settings`. Disconnect the governing site if one is shown, then regenerate the API key and copy it.
3. On the governing site, go to `OneLogs > Settings`. Edit the brand site under Brand Sites (or add it), paste the key and save.
