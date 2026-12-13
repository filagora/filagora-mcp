# Changelog

All notable changes to this package are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [Unreleased]

## [0.1.0] - 2026-12-13

### Added

- A read-only MCP server for the public forum, off by default: `list_forums`, `search_threads` and `read_thread`, answered as a signed-out visitor, throttled by address (an IPv6 /64 counts as one).
- The `ForumUrls`, `PostText` and `Labels` contracts for the host's addresses, post rendering and titles.
