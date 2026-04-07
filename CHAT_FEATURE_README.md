# Tour Chat Feature - Implementation Guide

## Overview
A chat feature has been added to facilitate communication between potential clients (tenants) and admins when scheduling office tours. This allows both parties to discuss availability, reschedule if needed, and clarify tour details.

**Note:** This is a demo implementation using direct PHP form submissions (no APIs or JavaScript required).

## Features Added

### 1. Database Changes
- **New Table**: `messages` - Stores all chat messages linked to tour requests
  - Tracks sender, message content, read status, and timestamps
  - Foreign keys to `requests` and `users` tables with cascade delete

### 2. Tenant Interface
- **File**: `Tenant/chat.php`
- **Features**:
  - View all tour conversations in a list
  - Click to view specific conversation
  - Message history with timestamps
  - Unread message count badges
  - Tour status display in chat header
  - Send messages via form submission
- **Dashboard Integration**: Added "Tour Conversations" section to `Tenant/index.php` showing recent chats

### 3. Admin Interface
- **File**: `admin/chat.php`
- **Features**:
  - View all tenant conversations in a table
  - See unread message counts
  - Preview last message in conversation list
  - Tenant details displayed in chat header
  - Send messages via form submission
- **Integration**: Added "Chat" button in `admin/requests.php` for each tour request

### 4. Navigation Updates
- **Admin Sidebar**: Added "Tour Chats" menu item with chat icon
- **Tenant Sidebar**: Added "Tour Chats" menu item with chat icon
- Both show active state when on chat pages

## How to Use

### For Tenants:
1. Request a tour for an office (via `office.php`)
2. Navigate to "Tour Chats" in the sidebar or dashboard
3. Click on a conversation to view messages
4. Type messages in the text box and click "Send"
5. Page reloads to show the new message

### For Admins:
1. Go to "Tour Chats" in admin sidebar or "Requests" page
2. Click "Chat" button next to any tour request
3. View conversation history with tenant
4. Reply to messages to discuss scheduling
5. Page reloads to show the new message

## Installation Steps

### Option 1: Fresh Database
If setting up from scratch, import the updated `ikigai.sql` file which includes the `messages` table.

### Option 2: Existing Database
Run the migration file to add the chat feature:
```bash
mysql -u your_username -p ikigai < migrate_chat.sql
```

Or execute the SQL in phpMyAdmin:
1. Open phpMyAdmin
2. Select the `ikigai` database
3. Go to SQL tab
4. Paste and execute the contents of `migrate_chat.sql`

## Technical Details

### How It Works
- **Form Submissions**: Messages are sent via POST form submissions
- **Page Reloads**: After sending a message, the page redirects to itself to show the new message
- **Read Tracking**: Messages are automatically marked as read when viewing a conversation
- **Security**: Role-based access control, tenants can only see their own conversations

### Database Schema
```sql
CREATE TABLE `messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `request_id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `request_id` (`request_id`),
  KEY `sender_id` (`sender_id`)
);
```

## Files Modified/Created

### Created:
- `Tenant/chat.php` - Tenant chat interface
- `admin/chat.php` - Admin chat interface
- `migrate_chat.sql` - Database migration file

### Modified:
- `ikigai.sql` - Added messages table definition
- `Tenant/index.php` - Added tour conversations section with recent chats
- `Tenant/includes/header.php` - Added "Tour Chats" nav item
- `admin/includes/header.php` - Added "Tour Chats" nav item
- `admin/requests.php` - Added "Chat" button per request

## Future Enhancements (Optional)
- AJAX-based real-time updates without page reloads
- Email notifications for new messages
- File attachments in chat
- Message typing indicators
- Search within conversations
- Archive old conversations

## Troubleshooting

### Messages not appearing:
1. Verify the `messages` table exists in the database
2. Check that you have at least one tour request
3. Verify session is active (user is logged in)

### "Chat not found" error:
1. Ensure the tour request exists
2. Verify you're accessing the correct request ID
3. Check that the request type is 'tour'

### Database errors:
1. Ensure foreign key constraints are properly set
2. Verify `request_id` references valid tour requests
3. Check user permissions on database
