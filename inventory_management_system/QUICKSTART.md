# Quick Start Guide

Get your Inventory Management System up and running in 5 minutes!

## Step 1: Install Dependencies

```bash
npm run install-all
```

This will install dependencies for both the server and client.

## Step 2: Configure Backend

1. Navigate to the server directory:
   ```bash
   cd server
   ```

2. Create a `.env` file:
   ```bash
   # Windows (PowerShell)
   New-Item .env -ItemType File
   
   # Or create manually with these contents:
   PORT=5000
   NODE_ENV=development
   JWT_SECRET=your-super-secret-jwt-key-change-in-production
   CLIENT_URL=http://localhost:3000
   ```

3. Initialize the database:
   ```bash
   npm run init-db
   ```

   This creates the SQLite database and sets up a default admin user:
   - **Username:** `admin`
   - **Password:** `admin123`

## Step 3: Start the Application

From the root directory:

```bash
npm run dev
```

This starts both:
- Backend server at `http://localhost:5000`
- Frontend app at `http://localhost:3000`

## Step 4: Access the Application

1. Open your browser and navigate to `http://localhost:3000`
2. Login with the default credentials:
   - Username: `admin`
   - Password: `admin123`

## What's Next?

1. **Add Products**: Go to Products → Add Product
2. **Manage Inventory**: Set stock levels in the Inventory section
3. **Record Sales**: Use the Sales page to record transactions
4. **View Analytics**: Check the Analytics dashboard for insights
5. **Monitor Alerts**: Get notified about low stock items

## Troubleshooting

### Port Already in Use

If port 5000 or 3000 is already in use:

1. Edit `server/.env` and change `PORT=5000` to another port
2. Edit `client/package.json` scripts to use a different port:
   ```json
   "start": "PORT=3001 react-scripts start"
   ```

### Database Issues

If you encounter database errors:

1. Delete the database file: `server/database/ims.db`
2. Run `npm run init-db` again

### Connection Issues

Make sure:
- Backend server is running on port 5000
- Frontend can reach the backend API
- Check browser console for connection errors

## Development Tips

- Backend auto-reloads with nodemon
- Frontend hot-reloads with React's development server
- Real-time updates work automatically via Socket.IO
- Check browser console and terminal for logs

## Need Help?

Refer to the main [README.md](README.md) for detailed documentation.
