# Send results from Sailwave to the website

For the scorer. The scorer must be able to publish results on the website.

Get these items from the website administrator before you start:

- Server name (for example `ftp.example.org`)
- User name
- Password
- Port number for secure FTP (for example `10021`)

## A. Set up the PC (one time on each PC)

1. In Sailwave, select **Setup → Global Options**.
2. Open the **FTP** tab.
3. Type the server name, the user name and the password.
4. Type the port number in the **Port** box. Do not leave this box empty. An empty box sends your password without encryption.
5. Leave all other boxes empty. Do not select the passive transfer box.

For secure FTP (explicit FTPS), Sailwave uses the usual port number plus 10000. If the usual port is 21, type `10021`.

## B. Send the results

1. Select **Publish → Results...** or **Publish → Results V2...**. Do not select **Results for a blog...**.
2. Select the items to publish. Click **Next**.
3. Set **Style** and **Effects** to the club settings.
4. Set **Destination** to **A website using FTP/SFTP/SSH/FTPS**.
5. Type a name in the **Filename** box.
6. Click **Publish**.
7. If a message says that the connection can take a few seconds, click **OK**.
8. Make sure that the message says **Page uploaded**. Click **OK**.

The message shows only the file name. It is not a web address.

## C. Publish the results on the website

Nothing is public until you do these steps. (If the club uses automatic posting, a good file becomes public without them.)

1. Wait for the email **Results are waiting**. This takes a few minutes. To go faster, open **Post Results** a minute after you send the file and click **Check for new files now**.
2. Click the link in the email. Log in.
3. Click **Check and publish**.
4. If the website asks for the regatta, select it.
5. Read the messages. Examine the results.
6. If the website asks you to confirm the warnings, select the box only if the file is correct.
7. Click **Publish these results**.

If the file is wrong, do not publish it. Correct it in Sailwave and do part B again.

If you publish the wrong results, open **Post Results** and click **Put the old one back**. If there is no earlier version, click **Take down** beside the regatta, tick the box and confirm. The page then says results will be posted here, and the file is kept so it can be put back.

## If a problem occurs

Do not change the file name to correct an error.

| Message or problem | Cause | Action |
|---|---|---|
| Connection refused | The port number is wrong | Correct the **Port** box |
| Hostname could not be resolved | The server name is wrong, or there is no internet | Check the server name and the connection |
| Unable to authenticate the specified user | The user name or password is wrong | Type both again. Capital letters are important |
| File upload failed - (The specified file name contains invalid characters or is too long) | The server cannot save the file. The file name is not the problem | Tell the website administrator |
| No email after 10 minutes | The file did not arrive, or the email did not | Open **Post Results** and click **Check for new files now**. If the file is still not there, tell the website administrator |
| Email **A results file was not accepted** | The file is not a Sailwave results page | Do part B again. Select **Results...** or **Results V2...** |
| FTP does not work on this network | The network stops FTP | In part B, save the file on the PC. Then open **Post Results**, click **Upload a file** and do part C from step 4 |

If you send the same file two times, the website keeps one copy.
