# OneAccess - Setup Guide

This guide will walk you through the steps to set up OneAccess for your WordPress site network, including plugin installation and connecting your brand sites to the governing site. Once your sites are connected, see the [Usage Guide](../../README.md#usage-guide) to start managing users across them.

## Prerequisites

- WordPress 6.9 or later, and PHP 8.2 or later.
- Multiple standalone WordPress installations that can reach each other over the network.
- Administrator access to every site.
- The WordPress REST API enabled on every site.

## Installation

1. Download the [latest OneAccess plugin zip](https://github.com/rtCamp/onepress/releases/download/stable/oneaccess.zip) and install it on the governing site and brand sites.
2. Activate the plugin.

Stored API keys are encrypted with a key derived from your WordPress salts, so rotating the salts empties them. To keep them when you rotate salts, define `ONEPRESS_ENCRYPTION_KEY` and `ONEPRESS_ENCRYPTION_SALT` in `wp-config.php`. Define them before you add any keys, or enter the keys again after you do.

## Setting Up OneAccess

### Plugin Setup

1. After activating the plugin, choose the Site Type in the prompt that appears on the `Plugins` and `OneAccess` screens: either 'Governing Site' or 'Brand Site'. This is a one-time selection, and can only be changed by removing the plugin.
   - **Governing Site:** The central site that manages the users of the brand sites it connects. There should be only one governing site in the network.
   - **Brand Site:** The individual sites that connect to a governing site and have their users managed from it.
2. On the brand site, navigate to `OneAccess > Settings` to get the API key.
3. On the governing site, navigate to `OneAccess > Settings`, and add the brand site by entering the Site Name, Site URL and the API Key obtained from the brand site.

### User Roles

OneAccess creates two roles, and gives one of them to the user who chooses the site type:

- **Network Admin**, on the governing site: manages users across the brand sites, and approves or rejects profile update requests.
- **Brand Admin**, on a brand site: manages the site's OneAccess settings, and requests profile changes for its users.

## Next Steps

See the [Usage Guide](../../README.md#usage-guide) to start managing users across your brand sites.
