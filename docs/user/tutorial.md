# Tutorial: your first records

**For:** new users who have just got access to YARM.

**Time:** about 20 minutes.

In this tutorial you catalogue two books and a translation of one of them,
find all three, and export them as a file. Along the way you use the most
important parts of YARM: import, the result list, the record form, search, and
export.

At the end you have three records and a file that contains exactly these three
titles.

## Before you start

- **An account with a role that can add records,** for example Author/Editor
  (own records). If you don't have an account yet, see
  [First login](first-login.md). If the menu doesn't show **Add** and
  **Import**, ask your administrator for this role.
- **The sample file** [`sample.ris`](tutorial/sample.ris). Open the link and
  use the download button to save it on your computer. It contains two books
  by Maja Lindqvist. The books, the author, and the publishers are invented.
- **A text editor** to look at the exported file at the end, for example
  Notepad.

The tutorial works once per installation. If someone already did it on your
installation, the import in step 2 says the records are **already in DB**, and
the search in step 5 finds more than three records. Then ask your
administrator to delete the earlier tutorial records (the titles *The
Lighthouse Keeper's Year*, *Winter Harbour*, and *Das Jahr des
Leuchtturmwärters*), or to give you a test installation.

## Step 1: Log in

1. Open YARM and log in with your email address and password.
2. Click **Home**.

**You should see** the start page with **Most recent publications** on the
left and **My Account & Settings** on the right, with your name and role.

More: [Log in](first-login.md#log-in),
[Change your settings](first-login.md#change-your-settings).

## Step 2: Import the two books

1. Click **Import** in the menu.
2. Next to **Choose file**, click **Browse** and choose `sample.ris`. Leave
   **Records** empty.
3. Enter `Tutorial` in **Source of Data**.
4. Click **Import**.

![The Import form with the sample file and Source of Data Tutorial](images/tutorial-import-form.png)

**You should see** the summary:

```text
- Total datasets: 2
- 2 Datasets imported
- No Dataset updated
- No Dataset already in DB
```

![The import summary with 2 Datasets imported](images/tutorial-import-result.png)

If the Import form also has the box **Process import in background** and it is
ticked, YARM runs the import in the background. The summary then appears on a
page of its own, below **Background import** and its status, and the page ends
with the button **Back to import** instead of the Import form.

More: [Import records](import-export.md#import-records).

## Step 3: Check an imported book

Imported records get the status **Imported** until someone checks them.

1. Click **Show** > **Today**.
2. **You should see** both books, *The Lighthouse Keeper's Year* and *Winter
   Harbour*, each marked **Imported** in red. Records that others added today
   can appear in the list too.

   ![Show > Today with the two imported books](images/tutorial-today.png)

3. Click the eye icon next to *The Lighthouse Keeper's Year*. The page
   **Reference details** opens. Under **Notes**, a red box says **Importer
   preparation actions during import**: YARM notes what it changed during the
   import, here that it took the language from the file. You don't need to do
   anything about it.
4. Click **Edit**. At the end of the form, a **Warning** says **Language
   source missing. Set language source = language target for secondary
   literature.**, and the save button says **Save anyway**. The file only gave
   the language of the book, not the language of its original.

   ![The warning Language source missing above the button Save anyway](images/tutorial-language-warning.png)

5. Near the top of the form, set **Source** to **English**. This book isn't a
   translation, so the language of its original is the same as its own
   language (**Target**: English). The warning disappears, and the button
   says **Save Record** again.
6. Near the end of the form, set **Status** to **Checked**.

   ![The Status field set to Checked](images/tutorial-edit-status.png)

7. Click **Save Record**.

**You should see** **Data ID … updated!** and the details of the book, now with
**Original language: English**. In result lists, it is no longer marked
**Imported**.

More: [View a record](records.md#view-a-record),
[Change a record](records.md#change-a-record),
[Statuses](concepts.md#statuses).

## Step 4: Add the translation

The first book was translated into German. You add the translation by hand
and link it to the original title.

1. Click **Add** in the menu. The page **Add data** opens.
2. Leave **Type** at **Book Whole**.
3. In the **Author** row, type `Lindqvist`. YARM suggests **Lindqvist, Maja**,
   the name that came with the import. Click the suggestion. YARM fills in the
   first name.

   ![The suggestion Lindqvist, Maja below the Author field](images/tutorial-author-suggestion.png)

4. In the **Translator** row, enter `Becker` and, as **First name**, `Jonas`.
5. Fill in:

   | Field | Value |
   | --- | --- |
   | **Title** | `Das Jahr des Leuchtturmwärters` |
   | **Year** | `2021` |
   | **Target** | German |
   | **Source** | English |
   | **Place** | `Wien` |
   | **Publisher** | `Beispiel Verlag` |
   | **Title Original** | `The Lighthouse Keeper's Year` |
   | **Year** (next to Title Original) | `2016` |

6. Under **Library**, tick **Primary**: this record is a translation.

   ![The lower part of the form with Primary ticked and Status Checked](images/tutorial-add-translation.png)

7. Click **Save Record**.

**You should see** **New Dataset created (ID = …)** and the **Reference
details**, with **Library: Primary**, **Translator(s): Becker, Jonas**,
**Language: German**, **Original language: English**, and **Original title:
The Lighthouse Keeper's Year**.

![Reference details of the translation](images/tutorial-translation-details.png)

More: [Add a record](records.md#add-a-record),
[Names and roles](concepts.md#names-and-roles).

## Step 5: Find all three records

1. Click **Search** in the menu.
2. In **Search criteria**, choose **Author**, then **contains**, and enter
   `Lindqvist`.

   ![The search form with Author contains Lindqvist](images/tutorial-search-form.png)

3. Click **Search**.

**You should see** **3 items found**: the two books and the translation. The
translation shows **Trans.: Becker, Jonas**.

![The search result with 3 items found](images/tutorial-search-result.png)

More: [Search](search.md#search).

## Step 6: Export the three records

1. In the sidebar box **Select for further action**, choose **All records**.
2. In the box **Export selected**, set **Export to** to **RIS**.

   ![Export selected with Export to set to RIS](images/tutorial-export.png)

3. Click **Export records**. Your browser downloads `ris_export.ris`.

More: [Export records](import-export.md#export-records).

## Check your result

Open `ris_export.ris` in a text editor. It contains three records. Their title
lines are:

```text
TI  - Das Jahr des Leuchtturmwärters
TI  - The Lighthouse Keeper's Year
TI  - Winter Harbour
```

If the file has these three titles, you have completed the tutorial.

## What's next

- Learn the other fields of the record form: [Records](records.md).
- Organize records in groups: [Result lists](lists.md).
- Find and merge duplicates: [Duplicates](duplicates.md).
- Optional: remove the tutorial records again. Open each one and click
  **Delete** (see [Delete a record](records.md#delete-a-record)).
