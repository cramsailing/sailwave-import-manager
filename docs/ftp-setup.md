# FTP setup for Sailwave

For the scorer, once per scoring PC. Sailwave keeps its FTP settings on the PC, not in the series file, so a second PC needs the same steps.

## What to ask the website person for

- Server name (for example `ftp.example.org`)
- User name and password for your sender account
- Whether to use secure FTP, and the port (this goes in Setup → Global Options → FTP)

## Steps

1. **Enter the FTP settings once.** In Sailwave choose **Setup → Global Options** and open the **FTP** tab. Enter the server, user name and password. **Port:** for plain FTP leave it at 21. For secure FTP (explicit FTPS), enter the real port **plus 10000**: if the host's port is 21, enter 10021. Leave the folder empty unless told otherwise. These settings are kept on this PC, not in the series file.
2. Open the **Publish** menu and choose **Results...** (Ctrl+P) or **Results V2...**. Do not choose "Results for a blog...": the site cannot confirm the event from it. Choose what to publish on the first page (**Publish web page :: results options**) and click **Next**.
3. On the second page (**Publish web page :: destination options**), leave **Style** as you normally use it and set **Destination** to **A website using FTP/SFTP/SSH/FTPS**. The page says where the file will go ("Will be uploaded to ..."), and the button on it opens the connection settings from step 1 if you need to change them. The **Filename** box shows the name the file will have (for example `26-Caseville.htm`).
4. Click **Publish**. Within a few seconds Sailwave shows a **Message...** box. Success says **"Page uploaded. You can publicise the page using this address:-"** followed by the file name. The address is only the file name; it is not a web page, so ignore the suggestion to publicise it. Click **OK**. A failure shows a similar box with an error message: see the table below.
5. Wait for the email "Results are waiting" or ask the person who confirms to look at **Post Results**. Nothing is public until they confirm (unless the club has switched on automatic posting).

Sending the same file name again replaces the earlier copy in the inbox. That is fine: the site keeps every version it has taken.

## If Sailwave shows an error

These appear in the same **Message...** box instead of "Page uploaded".

| Message | What it means | What to do |
|---|---|---|
| Connection refused | Wrong port | Check the port. For secure FTP add 10000 to the host's port |
| Hostname could not be resolved | Wrong server name, or the PC has no internet | Check the spelling and the connection |
| Unable to authenticate the specified user | Wrong user name or password (Sailwave does not say which) | Retype both. Passwords are case sensitive |
| File upload failed - (The specified file name contains invalid characters or is too long) | **Misleading.** The login worked but the server refused to write the file: the account's folder is missing, wrong or not writable. The file name is fine | Do not rename the file. Tell the website person that uploads are refused. Nothing reached the site |

## If there is no error but nothing arrives

- Wait a few minutes: a file is only picked up once it has not changed for a minute or so.
- A login that works but cannot write shows the file-name error in the table above, which is misleading. If you see it, or if no "waiting" email arrives in about ten minutes, tell the website person.
- An email "A results file was not accepted" means the file was received but is not a Sailwave results page (for example a page saved from a browser). Publish again with Results or Results V2.
- The same file sent twice produces one entry only. If you changed nothing, there is nothing new to confirm.
