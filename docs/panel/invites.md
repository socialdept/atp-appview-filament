# Invites

The pages for atp-appview's [invite codes and gate](https://github.com/socialdept/atp-appview/blob/main/docs/getting-started/invites.md): who is waiting, who got in and how, the codes, and an Invites section on every identity's page. They are on by default, and `invites(false)` leaves them all out. Codes work with the gate off too, so the pages show either way.

## Waitlist

Every account that has reached the invite gate, in three tabs: Waiting, Let in and Revoked. Waiting puts the accounts that waited longest first, the order **Let in the next** takes them in, 50 by default. The navigation shows how many are waiting.

Each row shows the account, how it came in (an invite code, an admin, a user from before the gate, the hosting PDS, or the waitlist), who invited it, its sign-in attempts and when it was first seen and let in. From a row:

| Action | What it does |
|---|---|
| Let in | Admits an account waiting or revoked |
| Stop invites | The account earns no more codes, and the codes it holds are disabled |
| Allow invites | It earns codes again |
| Revoke access | It can no longer sign in, and cannot redeem another code |
| Revoke and take down | Also takes it down on the hosting PDS. Shown for accounts there only |

## Invite codes

Every code, with its holder (the app's name for a code no account holds), where it came from (earned, given, issued, or made for a sign-up), how many of its uses are spent, and whether it is available, used up, expired or disabled. Filter by source or state.

- **Give codes** gives an account codes to pass on, picked with the account search. Given codes do not count toward what it earns.
- **Issue a code** makes a code no account holds, with its uses and an optional expiry.
- **Disable**, on a code that is still available, stops it being used to sign in, or to sign up on the hosting PDS. Accounts it already let in keep their access.

## On the dashboard

With the dashboard widgets on, two more rows follow the plugin's own:

- **Invites**: accounts waiting and new in the last week, accounts let in by how they came in, codes used for new accounts and for existing ones, available codes by source, whether the gate is on and how often accounts earn a code, and revoked accounts.
- **Waiting longest**: the five accounts at the front of the waitlist, each with **Let in**. It shows while the gate is on.

## On an identity's page

An Invites section between the profile and the records: the account's access and how it came in, who invited it and with which code, whether it earns codes, the accounts it brought in and the size of its whole branch, and the codes it holds. Its actions are the waitlist's, plus **Give codes**. Opening it earns no codes.
