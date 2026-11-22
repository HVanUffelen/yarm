# First login

**For:** everyone who starts using YARM.

**Who can do this:** anyone can register. To work in YARM, an administrator
must then give your account a role (see [Roles](concepts.md#roles)).

## Register an account

### Before you start

- The address of your YARM installation, for example
  `https://yarm.example.org`.
- An email address you can read. YARM sends the verification link there.

If you already have an account, skip to [Log in](#log-in).

### Steps

1. Open the YARM address. The start page says **You must log in to use the
   system!**
2. Click **Register** at the top right.
3. Enter your **Name**, **E-Mail Address**, **Password**, and the password
   again in **Confirm Password**.
4. Click **Register**.

![The Register form with Name, E-Mail Address, Password, and Confirm Password](images/register-form.png)

### Result

YARM shows **Verify Your Email Address** and sends you an email with a
verification link. You can't work with records yet: you must verify your email
address, and an administrator must approve your account. YARM also emails the
administrator about your registration.

## Verify your email address

### Before you start

You have registered.

### Steps

1. After registering, YARM shows **Verify Your Email Address**. The email is
   on its way.

   ![The page Verify Your Email Address](images/verify-email.png)

2. Open the email **Verify Email Address** and click the **Verify Email
   Address** button.

If the email doesn't arrive, click **click here to request another** on the
same page. YARM shows **A fresh verification link has been sent to your email
address.**

### Result

Your email address is verified. If an administrator has already approved your
account, YARM opens with your name at the top right and the menu of your role:
**Home**, **Show**, **Search**, and so on. If not, YARM logs you out and shows
**Your account is waiting on approval!** (see
[Wait for approval](#wait-for-approval)).

If no email arrives at all, check your spam folder, then ask your
administrator: the installation must be able to send email.

## Wait for approval

New accounts have the role **Guest**, which can't work with records. Until an
administrator gives your account another role, logging in ends with **Your
account is waiting on approval!** Ask your administrator when you have
registered (see [Approve a new user](admin-users.md#approve-a-new-user)).

![The login page with the message Your account is waiting on approval!](images/login-waiting-approval.png)

## Log in

### Before you start

You have an account with a verified email address and a role other than
Guest.

### Steps

1. Open the YARM address and click **Login**.
2. Enter your **E-Mail Address** and **Password**. Tick **Remember Me** if
   you want to stay logged in on this computer.
3. Click **Login**.

### Result

YARM shows **Logged in** with **Welcome** and your name. Click **Home** to see
the start page with **Most recent publications** and **My Account &
Settings**.

![The start page with Most recent publications and My Account & Settings](images/home-start.png)

| Message | Meaning |
| --- | --- |
| **Your account is waiting on approval!** | Your account still has the role Guest. Ask your administrator. |
| **Your account is disabled. Please contact an administrator.** | An administrator has disabled your account. |
| **These credentials do not match our records.** | The email address or the password is wrong. |

## Reset a forgotten password

### Before you start

Your account exists, and the installation can send email.

### Steps

1. On the login page, click **Forgot Your Password?**
2. Enter your **E-Mail Address** and click **Send Password Reset Link**.
   YARM shows **We have e-mailed your password reset link!**
3. Open the email and click the reset button.
4. Enter your **E-Mail Address**, the new **Password**, and the password again
   in **Confirm Password**. Click **Reset Password**.

### Result

You are logged in with the new password.

## Change your password

### Before you start

You are logged in.

### Steps

1. Click your name at the top right, then **Change Password**.
2. Enter your **Current Password**, the **New Password**, and the new password
   again in **Confirm New Password**. The new password needs at least 8
   characters.
3. Click **Change Password**.

### Result

YARM shows **Password changed successfully!** Use the new password from your
next login.

## Change your settings

### Before you start

You are logged in with a role other than Guest or Website.

### Steps

1. Click **Home**. The box **My Account & Settings** shows your current
   settings.
2. Click **Edit**.

   ![The settings window with Group, User language, export format, and the other settings](images/settings-dialog.png)

3. Change the settings you need:

   | Setting | Meaning |
   | --- | --- |
   | **Group** | The group that new records get by default. |
   | **User language** | The language of menus and messages (Dutch, English, French, German, Hungarian, Italian, Polish, Romanian). It doesn't translate records. |
   | **Preferred export format** | The format that **Export selected** suggests. |
   | **View Style** | How records look in result lists, for example **YARM** or **ZOOTAXA**. |
   | **Sortorder** | The default sort order of result lists. |
   | **Records per page** | How many records a result list shows per page. |
   | **Check to enable autocompletion** | Suggestions while you type names and other values. |
   | **Check if PDF is readable** | Checks uploaded PDF files for readable text. |
   | **Show modal for new names** | Opens a form with more details when you add a new name. |
   | **Show duplicates** | Marks possible duplicates in result lists (see [Duplicates](duplicates.md)). |

4. Click **Save changes**.

### Result

**My Account & Settings** shows the new values, and YARM uses them from now
on.

## Related topics

- [Terms and data model](concepts.md)
- [Search and browse](search.md)
- [Users and groups](admin-users.md) (administrators)
