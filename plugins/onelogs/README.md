![Banner](./.wordpress-org/banner.png)

# OneLogs [![Project Status: Active – The project has reached a stable, usable state and is being actively developed.](https://www.repostatus.org/badges/latest/active.svg)](https://www.repostatus.org/#active)

> **OneLogs** is a [OnePress](https://rtcamp.com/onepress/) ecosystem plugin that shows the **activity logs of connected WordPress sites** on one governing site. It is built on the logs that the [Stream](https://wordpress.org/plugins/stream/) plugin records, so Stream must be installed and active on every site.

---

## 💡 Why OneLogs?

Stream records who did what on a single site. When a team runs many brand, regional or client sites, checking each site's log one by one is slow, and problems go unnoticed.

**OneLogs** lets one governing site read the Stream activity logs of every brand site it connects, from a single dashboard. Each brand site keeps its logs and shows only its own.

### Benefits

- **One Place to Look:** Read the activity logs of every connected brand site from the governing site.
- **Built on Stream:** Uses the events Stream already records, without changing how Stream stores them.
- **Separate Sites, Separate Keys:** Each brand site has its own API key.
- **No Copies:** Logs stay on the site that recorded them and are read when you open the dashboard.
- **Filters and Export:** Narrow the logs by site, context, action, user, date range and summary text, and export them to CSV.

---

## Getting Started

OneLogs requires the [Stream](https://wordpress.org/plugins/stream/) plugin, installed and active on every site that runs OneLogs, including the governing site.

1. Install and activate Stream and OneLogs on all sites. On a multisite network, network-activate them.
2. Choose which site is the governing site, and make the others brand sites.
3. Copy the API key of each brand site from its `OneLogs > Settings` page.
4. On the governing site, add each brand site under `OneLogs > Settings` with its name, URL and API key.

## Frequently Asked Questions

#### Does OneLogs replace Stream?

No. Stream records the activity on each site, and OneLogs shows those records. Stream must be installed and active on every site that runs OneLogs, including the governing site.

#### Does OneLogs copy logs to the governing site?

No. Logs stay in each site's Stream records, and are read when you view them.

#### What filters are supported?

You can filter the logs by `Site` (on the governing site), `Context`, `Action`, `User` and `Date Range`, and search the `Summary` column.

#### Can brand sites view logs from other sites?

No. The governing site can view the logs of the brand sites it connects. A brand site can only view its own logs.

#### What happens to the logs if I deactivate or delete OneLogs?

Nothing. The logs belong to Stream and stay where they are. Deleting OneLogs removes only its own settings and site connections.

#### Troubleshooting

1. **A brand site's logs do not load on the governing site**
   - Ensure both Stream and OneLogs are active on the brand site
   - Check that the API key saved on the governing site matches the key on the brand site's `OneLogs > Settings` page
2. **CSV export is missing data**
   - Try exporting without filters to confirm the data is correctly fetched
   - Verify configured filters aren't too restrictive

## Development & Contributing

OneLogs is under active development and maintained by [rtCamp](https://rtcamp.com).

Contributions are welcome and encouraged!

You can join the development and discussions on [GitHub](https://github.com/rtCamp/onepress). Feel free to report issues, suggest features, or contribute code.

To learn more about contributing to OneLogs, please read the [Contributing Guide](../../docs/CONTRIBUTING.md).

For development guidelines, please refer to our [Development Guide](docs/DEVELOPMENT.md).
