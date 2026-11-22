# Users and groups

**Administrators only.** These tasks need the role Admin. The menu **Admin**
is only shown to administrators.

**For:** administrators who manage accounts.

## How accounts are created

There is no button to create accounts in the web interface. Accounts come
from two places:

- **Registration:** people register themselves (see
  [Register an account](first-login.md#register-an-account)). New accounts
  have the role **Guest** and can't work until you approve them.
- **The command line:** the first administrator, and any further
  administrator, is created on the server with `php artisan yarm:create-admin`
  (see the [installation guides](../installation/)).

Administrators also can't set or reset other users' passwords. Users change
their password themselves, or reset it with **Forgot Your Password?** (see
[First login](first-login.md#reset-a-forgotten-password)).

## Email verification

New users must verify their email address before they can work in YARM. Two
things on the server make this work:

- **YARM can send email.** Set the mail settings in `.env` (see
  [Database and mail](../CONFIGURATION.md#database-and-mail)). Without them,
  no verification email and no password reset email arrives.
- **The User model enables email verification.** `php artisan yarm:install`
  adds `implements \Illuminate\Contracts\Auth\MustVerifyEmail` to
  `app/Models/User.php`, on a new installation and when you update with the
  [update guide](../installation/update.md). Then registering sends the
  verification email.

To check an installation that was set up or updated differently, run this in
the application folder:

```bash
grep -n "class User" app/Models/User.php
```

If the line doesn't contain `MustVerifyEmail`, run `php artisan yarm:install`,
which adds it without changing anything else in the model. Without it, YARM
still asks new users to verify their email address, but only sends the email
when they click **click here to request another**.

## Find a user

1. Click **Admin** > **User Tables** > **Users**. The table **Admin table:
   Users** lists all accounts, five per page.
2. Type part of the name or email address into **Filter results by**. The
   table shows only the matching accounts.

![The Users table with Filter results by](images/admin-users-table.png)

## Approve a new user

### Before you start

The person has registered. Ask them to verify their email address too (see
[Verify your email address](first-login.md#verify-your-email-address)):
until they do, they can't use YARM even with a role.

### Steps

1. Find the user (see [Find a user](#find-a-user)).
2. Click the green pencil in the **Action** column.
3. Under **Role**, choose the role the person needs, for example **Author/Editor
   (own records)** (see [Roles](concepts.md#roles)).
4. Optional: under **Groups**, choose the groups the person works in. Hold
   **Ctrl** (**Cmd** on a Mac) to choose several.
5. Make sure **Enabled** is ticked.
6. Click **Save changes**.

![The edit window of a user with Enabled, Groups, and Role](images/admin-user-edit.png)

### Result

The person can log in and sees the menu of their role.

## Change a user's role or groups

1. Find the user and click the green pencil.
2. Change **Role** or **Groups**.
3. Click **Save changes**.

## Disable a user

A disabled user can't log in, and their API tokens are deleted. Their records
stay.

### Steps

1. Find the user.
2. Click the red ban icon (**disable user**).
3. YARM asks **Do you really want to disable this user?** Click **Disable**.

![The window Do you really want to disable this user?](images/admin-disable-user.png)

### Result

The table shows **false** in **ENABLED**. When the user logs in with the
correct password, YARM shows **Your account is disabled. Please contact an
administrator.** With a wrong password, YARM only shows the usual **These
credentials do not match our records.**

![The login page with the message Your account is disabled. Please contact an administrator.](images/login-disabled.png)

You can't disable your own account: YARM shows **You can not delete
yourself.**

## Enable a user again

1. Find the user and click the green pencil.
2. Tick **Enabled**.
3. Click **Save changes**.

## Create a group

1. Click **Admin** > **Tables** > **Groups**.
2. Click **Add Group**.
3. Enter the **name**, for example `Project A`, and tick **Check to enable**.
4. Click **Save changes**.

The group appears in the table. Add users to it as in
[Change a user's role or groups](#change-a-users-role-or-groups). Users add
records to it on the record form or from a result list (see
[Add records to a group](lists.md#add-records-to-a-group-or-remove-them)).

To bulk-add records to a group yourself, you must be a member of the group,
too.

A group can't be deleted while records or other users belong to it: YARM
shows **Delete not allowed. GROUP in use!** Clear **Check to enable** instead
to hide it.

## Related topics

- [Terms and data model: roles](concepts.md#roles)
- [Controlled values](admin-tables.md)
- [First login](first-login.md)
- [Administration](../ADMINISTRATION.md) (server tasks: storage, logs, queues)
