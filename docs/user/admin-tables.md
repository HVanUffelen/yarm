# Controlled values

**Administrators only.** These tasks need the role Admin.

**For:** administrators who maintain the lists that users choose from on the
record form.

The lists are under **Admin** > **Tables**:

![The Admin menu with Tables and User Tables](images/admin-menu.png)

| Menu item | Used for |
| --- | --- |
| **Formats** | Export formats under **Export to** and **Preferred export format** |
| **Genres** | **Genre** on the record form |
| **Groups** | Groups (see [Create a group](admin-users.md#create-a-group)) |
| **Identifier Types** | Types in the **Identifiers** box |
| **Languages** | **Target**, **Source**, and the language search fields |
| **Names** | People linked to records |
| **Places** | The **Map** places of a record |
| **Roles** | Roles of people in a record, such as Author or Translator (not user roles) |
| **Statuses** | **Status** of a record |
| **Styles** | Citation styles under **View Style** and **Citation format** |
| **Types** | **Type** of a record |

User roles are under **Admin** > **User Tables** > **User Roles**. Change
them only if you know the permission names: YARM recognizes the Admin and
Website roles by their names, so don't rename them.

## Before you change a value

- YARM and optional packages find some values by their name, for example the
  statuses **Checked** and **Denied** and the user roles **Admin**, **Guest**,
  and **Website**. Don't rename or delete these. [Reference data](../REFERENCE_DATA.md)
  lists the values YARM needs.
- Renaming a value changes it on every record that uses it. To change the
  meaning, add a new value instead and move the records deliberately.

## Add a value

### Steps

1. Click **Admin** > **Tables** and the list, for example **Genres**.

   ![The Genres table with Add Genre, Filter results by, and the Action icons](images/admin-genres.png)

2. Click the green button **Add …**, for example **Add Genre**. The window
   **Add new data** opens.

   ![The window Add new data for a genre](images/admin-add-value.png)

3. Fill in the fields. Most lists only have **name**; some have more, for
   example **dwcode** (genre code) or **code** (language code).
4. Tick **Check to enable** so that users can choose the value.
5. Click **Save changes**.

### Result

The new value appears in the table. To find it, type part of the name into
**Filter results by**.

## Change a value

1. Find the value in the table, using **Filter results by** if needed.
2. Click the green pencil in the **Action** column. The window **Edit** opens.
3. Change the fields and click **Save changes**.

To hide a value from the forms without deleting it, clear **Check to enable**.

## Delete a value

1. Find the value and click the red trash icon.
2. YARM asks **Do you really want to delete : …?** Click **Delete**.

### Result

The value is removed from the table. If records still use the value, YARM
doesn't delete it and shows a message such as **Delete not allowed. TYPE in
use!**

Deleting a **Name** removes the person from all records that use it. Check
carefully before deleting a name.

## Related topics

- [Terms and data model](concepts.md)
- [Users and groups](admin-users.md)
- [Reference data](../REFERENCE_DATA.md)
