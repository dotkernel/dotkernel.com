---
title: "Security Policy | Report a vulnerability in Dotkernel"
description: "How to report a potential security vulnerability in a Dotkernel component, what to include in the report, and how we patch, release and publish a security advisory."
canonical_url: "https://www.dotkernel.com/security/"
language: "en"
---

# Tell us before you tell the internet

Security . Responsible disclosure

If you have encountered a potential security vulnerability in a Dotkernel project, write to
security@dotkernel.com. We will work with you to verify it and patch it, on every release branch under an
**active** or **maintenance** status. The details go public once the fix is out, never before.

- [Report by email](mailto:security@dotkernel.com)
- [Draft an advisory](https://github.com/dotkernel/dot-user/security/advisories/new)

| | |
| --- | --- |
| Contact | security@dotkernel.com |
| Patched | Active + maintenance branches |

Who knows what, when:

| Point | Who knows |
| --- | --- |
| On report | You and the maintainers |
| While patching | Still only you and us |
| Fix releases are out | An upgrade path exists |
| Advisory published | Everyone |

## A fix should exist on the day the details do

We request that you contact us at the address above and give the project contributors a chance to resolve the
vulnerability and issue a new release prior to any public exposure. This is not about keeping a problem quiet.
It is about which of two events happens first.

Published first, a vulnerability is a window that every reader can use and no one can close. Published after the
release, it is a note telling people whether they were affected and what version to move to.

**What we ask of you.** Send the report privately, and wait for the fix release before you write it up, talk
about it or open an issue. We will tell you when the advisory is out. If you would like to be named as the
reporter in the advisory, say so. If you would rather not be, that is the default.

## What happens after you press send

Two steps are yours, four are ours. Nothing becomes public until the patched releases exist.

**Your side**

- **You send the report, privately.** By email, or as a draft advisory on the repository. Name the component or
  components affected, describe how to reproduce the issue, and summarise the vulnerability and its impact.
- **You hold the details.** No public issue, no pull request that gives the bug away, no write-up yet. This is
  the whole ask, and it lasts only until the fix release.

**Dotkernel**

- **We verify it with you.** We confirm the vulnerability and establish which release branches carry it. If we
  cannot reproduce it from the report, we come back to you rather than close it.
- **We patch every supported branch.** Every release branch under an **active** or **maintenance** status gets
  the patch. Age is not what decides it: a branch is covered as long as it carries one of those two statuses.
  You can check where a package stands on the
  [packages lifecycle page](https://www.dotkernel.com/dotkernel-packages-oss-lifecycle/).
- **We release the fix.** After patching the release branches, we immediately issue new security fix releases for
  each patched branch.
- **We publish the advisory.** It details the vulnerability and the recommendations for end users to protect
  themselves. It is listed at the bottom of the security page and goes out through our
  [feed](https://www.dotkernel.com/feed/).

## Three things, and we can start the same day

| Field | What to write |
| --- | --- |
| Component | Which package or packages are affected, and the version you tested against if you know it. |
| Reproduction | How to reproduce the issue. A request, a payload or a short script says more than a paragraph. |
| Impact | What an attacker gains, and what they need in order to get it - credentials, a role, a particular configuration. |

## Two private channels, and two things they are not

- **Email.** security@dotkernel.com works for every Dotkernel project, including the ones with no Security tab
  entry.
- **GitHub advisory.** Some of our packages accept a private report through GitHub. On those repositories the
  Security tab carries a **Report a vulnerability** button, which opens a draft advisory only you and the
  maintainers can read. Open that tab on the repository you are reporting against to see whether it is offered.
  Example: [dot-user](https://github.com/dotkernel/dot-user/security/advisories/new).
- **Not a public issue.** A vulnerability in an issue, a discussion or a pull request title is public the moment
  you submit it.
- **Not out of scope.** A package with no Security tab entry is still covered. It only means the report goes to
  the mailbox.

## Published advisories and articles

Advisories are listed at the bottom of [the security page](https://www.dotkernel.com/security/), most recent
first. An advisory appears there once the patched releases are out.

The full policy is also published at
[dotkernel/.github](https://github.com/dotkernel/.github/blob/main/SECURITY.md).
