# Client portal

Clients sign in on the same page as staff (`/login`) and land on `/portal`.

## Giving a client access

1. **Clients → Add client** (`clients.manage`).
2. Open it and **Invite to portal**. No email is sent: pass the one-time link on privately (valid 3 days).
3. Open the project → **Client portal** (`projects.portal`): choose the client, write the
   client-facing description, switch on **Share this project**.
4. Publish updates, send deliverables and share files from the same page.

Do not invite a client through **Users**: that creates a staff account.

## What a client can see

Only projects that are linked to their company, shared and not archived: name,
status, dates, the client-facing description, the project manager's name and
email, published updates, sent deliverables, shared files and the portal
discussion. Never tasks, task comments or files, the internal description,
health, members, client notes, people, money or other clients.

A client can accept a deliverable or ask for changes (with a comment), once per
version. They can send messages and upload files.

## Rules

- All contacts of one client company see the same projects.
- A project with shared history cannot be moved to another client.
- Switching a client's portal off signs its people out and blocks sign-in and invitations.
- Everything in the portal discussion is visible to the client.
- Notifications are in-app only: clients are not emailed.

Internal pages refuse client accounts as a group (`staff` middleware), and a test
walks every internal route to confirm it. New internal routes must go inside
that group; another test fails if a signed-in route is in neither group.
