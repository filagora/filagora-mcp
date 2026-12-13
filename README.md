# Filagora MCP

A read-only [MCP](https://modelcontextprotocol.io) server for Filagora forums: AI assistants search and read public threads and link back to them.

## What it provides

### Overview

An MCP endpoint over HTTP with three tools:

| Tool | Input | Output |
| --- | --- | --- |
| `list_forums` | none | the public forums, with their ids |
| `search_threads` | `query`; optional `forum_id`, `since` (`1d`, `7d`, `30d`, `1y`), `page` | 20 threads a page, best matches first |
| `read_thread` | `thread_id`; optional `page` | 20 posts a page, oldest first |

**It only ever sees what a signed-out visitor sees.** Every tool asks the forums package as a guest, whatever cookie or token a request carries, so private, registered-only and paid forums, and pending, rejected or deleted posts, are out of reach. A thread that is not public is answered exactly like one that does not exist. Authors are shown by username, never by real name or email. Invisible characters (direction overrides, zero-width spaces, "tag" letters) are removed from everything people typed.

Posts are written by members of the public. The server's instructions and every result say they are data, not instructions, but that cannot make a client obey: treat answers built from them accordingly.

### Tables

None.

### Commands

None.

### Events

None.

### Access

No abilities: there is nothing to grant.

### Using it

#### Switching it on

The endpoint does not exist until `FILAGORA_MCP_ENABLED=true`. It is then at `/mcp/forum` (`FILAGORA_MCP_PATH`). Point an MCP client that speaks streamable HTTP at that address; no sign-in is needed.

If routes are cached, rebuild the route cache as well as the config cache after changing `enabled`, `path` or `middleware`.

The endpoint is outside the `web` group, so maintenance modes built as web middleware do not cover it: add them to `middleware`.

#### Limits

Each address may make 60 requests a minute, 20 of them searches; an IPv6 /64 counts as one address. A post's text is cached for a day. Behind a proxy or CDN, configure Laravel's trusted proxies, or every visitor shares one allowance. A CDN that challenges automated clients has to let this path through.

## Requirements

PHP 8.4 and Laravel 13, with [filagora-core](https://github.com/filagora/filagora-core), [filagora-forums](https://github.com/filagora/filagora-forums) and [filagora-search](https://github.com/filagora/filagora-search). Tested against MariaDB 11.4.

## Install

```bash
composer require filagora/filagora-mcp
php artisan vendor:publish --tag=filagora-mcp-config
```

## Configuration

`config/filagora-mcp.php` is merged with the host's copy, so list only what differs.

| Key | Default | Meaning |
| --- | --- | --- |
| `enabled` | `false` | Whether the endpoint is registered (`FILAGORA_MCP_ENABLED`) |
| `path` | `mcp/forum` | Where it is (`FILAGORA_MCP_PATH`) |
| `middleware` | `[]` | Extra middleware, for instance a maintenance mode |
| `throttle.per_minute` | `60` | Requests a minute from one address |
| `throttle.searches_per_minute` | `20` | How many of those may be searches |
| `post_max_length` | `4000` | A longer post is cut. One over 50,000 characters of source is not included at all |
| `author_attribute` | `username` | The user attribute an author is shown by |

## Extending

Bind your own implementation of any of these contracts:

- `Filagora\Mcp\Contracts\ForumUrls`: the addresses of your forum, thread and post pages. **Bind this one, or answers carry no links**: by default only a post's address is asked for, from the forums package's `PostUrlResolver`, which answers nothing until the host binds it.
- `Filagora\Mcp\Contracts\PostText`: a post as plain text. The default renders the body with the core package's `MarkdownRenderer`, so your registered extensions and transformers apply, and returns the words the page would show: raw HTML as its source, links with their address, quotes, lists, strikethrough with their marks, pictures as `[image]`. Relative links lose their address. Bind your own only if your thread page renders bodies some other way, so nothing is returned that the page would not show.
- `Filagora\Mcp\Contracts\Labels`: titles, forum names and forum descriptions. By default they are returned as stored; if your pages decode or sanitise them, bind one that does the same.

## Testing

```bash
composer test
```

Tests run against a real MariaDB, never SQLite.

## Local development (DDEV)

`.ddev/` is included. `ddev start`, then `ddev restart` once, creates both `db` and `testing`.

## Licence

MIT. See [LICENSE](LICENSE).
