# Inventory Management System (IMS)

A comprehensive Inventory Management System built according to the course syllabus, featuring backend and frontend development, inventory management, analytics, automation, and real-time updates.

## Features

### Module 1: Skills Required
- ✅ Full-stack development (Node.js/Express backend + React frontend)
- ✅ Inventory and business logic implementation
- ✅ Reporting and analytics
- ✅ Security and authentication (JWT-based)
- ✅ Real-time updates using Socket.IO

### Module 2: Project Gap - Database Solutions
- ✅ SQLite database (easily migratable to PostgreSQL/MySQL)
- ✅ Real-time data updates with Socket.IO
- ✅ Efficient database queries with indexes

### Module 3: Awareness & Adoption Gap
- ✅ User-friendly web interface
- ✅ Mobile-responsive design
- ✅ Accessible UI components

### Module 4: Usability & Accessibility Gap
- ✅ Responsive design (works on desktop, tablet, mobile)
- ✅ Material-UI components for accessibility
- ✅ Clean, intuitive user interface

### Module 5: Operational Efficiency Gap
- ✅ Stock level management (min/max levels)
- ✅ Sales recording and tracking
- ✅ Inventory reports and analytics
- ✅ SQL database with comprehensive schema

### Module 6: Automation & Accuracy Gap
- ✅ Automated low stock alerts
- ✅ Automated overstock detection
- ✅ Scheduled tasks (daily reports, cleanup)
- ✅ Real-time inventory calculations

### Module 7: Data & Decision-Making Gap
- ✅ Sales analytics and trends
- ✅ Profitability analysis
- ✅ Category performance reports
- ✅ Data-driven dashboard

### Module 8: Integration & Scalability Gap
- ✅ RESTful API architecture
- ✅ Real-time updates via WebSocket
- ✅ Scalable database design
- ✅ Modular code structure

## Technology Stack

### Backend
- Node.js
- Express.js
- SQLite (can be migrated to PostgreSQL/MySQL)
- Socket.IO (real-time updates)
- JWT (authentication)
- Node-cron (automation tasks)

### Frontend
- React 18
- Material-UI (MUI)
- React Router
- Axios (API calls)
- Socket.IO Client
- Recharts (data visualization)

## Installation

### Prerequisites
- Node.js (v14 or higher)
- npm or yarn

### Setup

1. **Install dependencies:**
   ```bash
   npm run install-all
   ```

2. **Configure environment variables:**
   ```bash
   cd server
   cp .env.example .env
   # Edit .env with your configuration
   ```

3. **Initialize the database:**
   ```bash
   cd server
   npm run init-db
   ```

4. **Start the application:**
   ```bash
   # From root directory
   npm run dev
   ```

   This will start:
   - Backend server on `http://localhost:5000`
   - Frontend development server on `http://localhost:3000`

### Default Credentials
- Username: `admin`
- Password: `admin123`

**⚠️ Change these credentials in production!**

## Project Structure

```
new_ims/
├── server/                 # Backend API
│   ├── database/          # Database initialization
│   ├── middleware/         # Auth middleware
│   ├── routes/            # API routes
│   │   ├── auth.js
│   │   ├── products.js
│   │   ├── inventory.js
│   │   ├── sales.js
│   │   ├── analytics.js
│   │   └── alerts.js
│   ├── services/          # Automation services
│   └── index.js           # Server entry point
├── client/                # Frontend React app
│   ├── src/
│   │   ├── components/    # React components
│   │   ├── contexts/      # React contexts
│   │   └── hooks/         # Custom hooks
└── package.json
```

## API Endpoints

### Authentication
- `POST /api/auth/register` - Register new user
- `POST /api/auth/login` - User login

### Products
- `GET /api/products` - Get all products
- `GET /api/products/:id` - Get single product
- `POST /api/products` - Create product
- `PUT /api/products/:id` - Update product
- `DELETE /api/products/:id` - Delete product

### Inventory
- `GET /api/inventory` - Get all inventory items
- `GET /api/inventory/low-stock` - Get low stock items
- `GET /api/inventory/overstock` - Get overstock items
- `PUT /api/inventory/:id` - Update inventory

### Sales
- `GET /api/sales` - Get all sales
- `GET /api/sales/stats` - Get sales statistics
- `POST /api/sales` - Record new sale

### Analytics
- `GET /api/analytics/dashboard` - Dashboard metrics
- `GET /api/analytics/sales-trends` - Sales trends
- `GET /api/analytics/category-performance` - Category performance
- `GET /api/analytics/profitability` - Profitability analysis

### Alerts
- `GET /api/alerts` - Get all alerts
- `GET /api/alerts/unread-count` - Get unread count
- `PUT /api/alerts/:id/read` - Mark alert as read
- `PUT /api/alerts/read-all` - Mark all as read

## Features in Detail

### Real-Time Updates
The system uses Socket.IO to provide real-time updates for:
- New products added
- Inventory changes
- Sales recorded
- New alerts generated

### Automation
Scheduled tasks run automatically:
- **Hourly**: Low stock check
- **Daily 9 AM**: Generate daily inventory report
- **Daily 10 AM**: Check for overstock items
- **Daily Midnight**: Clean up old alerts (30+ days)

### Analytics & Reporting
- Dashboard with key metrics
- Sales trends (daily/weekly/monthly)
- Category performance
- Profitability analysis
- Top-selling products

## Development

### Backend Development
```bash
cd server
npm run dev  # Uses nodemon for auto-reload
```

### Frontend Development
```bash
cd client
npm start  # Starts React development server
```

## Production Deployment

1. Build the frontend:
   ```bash
   cd client
   npm run build
   ```

2. Set environment variables:
   - `NODE_ENV=production`
   - `JWT_SECRET` (use a strong secret)
   - `PORT` (your server port)

3. Start the server:
   ```bash
   cd server
   npm start
   ```

## Future Enhancements

- Migration to PostgreSQL/MySQL for production
- SSO integration (OAuth, SAML)
- Mobile app (React Native)
- Barcode scanning
- Export reports (PDF, Excel)
- Multi-warehouse support
- Supplier management
- Purchase orders
- Advanced forecasting

## License

MIT

## Contributing

This is an educational project built according to the course syllabus. Feel free to extend and improve it!
