import React, { useState, useEffect } from 'react';
import {
  Grid,
  Paper,
  Typography,
  Box,
  Card,
  CardContent,
} from '@mui/material';
import DashboardIcon from '@mui/icons-material/Dashboard';
import InventoryIcon from '@mui/icons-material/Inventory';
import ShoppingCartIcon from '@mui/icons-material/ShoppingCart';
import AttachMoneyIcon from '@mui/icons-material/AttachMoney';
import WarningIcon from '@mui/icons-material/Warning';
import TrendingUpIcon from '@mui/icons-material/TrendingUp';
import axios from 'axios';
import { LineChart, Line, XAxis, YAxis, CartesianGrid, Tooltip, Legend, ResponsiveContainer } from 'recharts';

const API_URL = process.env.REACT_APP_API_URL || 'http://localhost:5000/api';

export default function Dashboard() {
  const [dashboardData, setDashboardData] = useState(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    fetchDashboardData();
  }, []);

  const fetchDashboardData = async () => {
    try {
      const response = await axios.get(`${API_URL}/analytics/dashboard`);
      setDashboardData(response.data);
    } catch (error) {
      console.error('Error fetching dashboard data:', error);
    } finally {
      setLoading(false);
    }
  };

  if (loading) {
    return <Typography>Loading dashboard...</Typography>;
  }

  const metrics = dashboardData?.metrics || {};
  const topProducts = dashboardData?.top_products || [];

  const metricCards = [
    {
      title: 'Total Revenue',
      value: `$${Number(metrics.total_revenue || 0).toFixed(2)}`,
      icon: <AttachMoneyIcon sx={{ fontSize: 40 }} />,
      color: '#4caf50',
    },
    {
      title: 'Total Products',
      value: metrics.total_products || 0,
      icon: <InventoryIcon sx={{ fontSize: 40 }} />,
      color: '#2196f3',
    },
    {
      title: 'Low Stock Items',
      value: metrics.low_stock_count || 0,
      icon: <WarningIcon sx={{ fontSize: 40 }} />,
      color: '#ff9800',
    },
    {
      title: 'Inventory Value',
      value: `$${Number(metrics.inventory_value || 0).toFixed(2)}`,
      icon: <TrendingUpIcon sx={{ fontSize: 40 }} />,
      color: '#9c27b0',
    },
  ];

  return (
    <Box>
      <Typography variant="h4" gutterBottom>
        Dashboard
      </Typography>

      <Grid container spacing={3} sx={{ mt: 2 }}>
        {metricCards.map((card, index) => (
          <Grid item xs={12} sm={6} md={3} key={index}>
            <Card sx={{ height: '100%' }}>
              <CardContent>
                <Box display="flex" justifyContent="space-between" alignItems="center">
                  <Box>
                    <Typography color="textSecondary" gutterBottom variant="body2">
                      {card.title}
                    </Typography>
                    <Typography variant="h5" component="div">
                      {card.value}
                    </Typography>
                  </Box>
                  <Box sx={{ color: card.color }}>
                    {card.icon}
                  </Box>
                </Box>
              </CardContent>
            </Card>
          </Grid>
        ))}

        <Grid item xs={12} md={8}>
          <Paper sx={{ p: 3 }}>
            <Typography variant="h6" gutterBottom>
              Top Selling Products
            </Typography>
            {topProducts.length > 0 ? (
              <Box sx={{ mt: 2 }}>
                <ResponsiveContainer width="100%" height={300}>
                  <LineChart data={topProducts}>
                    <CartesianGrid strokeDasharray="3 3" />
                    <XAxis dataKey="name" />
                    <YAxis />
                    <Tooltip />
                    <Legend />
                    <Line type="monotone" dataKey="total_sold" stroke="#8884d8" name="Units Sold" />
                    <Line type="monotone" dataKey="revenue" stroke="#82ca9d" name="Revenue ($)" />
                  </LineChart>
                </ResponsiveContainer>
              </Box>
            ) : (
              <Typography color="textSecondary" sx={{ mt: 2 }}>
                No sales data available
              </Typography>
            )}
          </Paper>
        </Grid>

        <Grid item xs={12} md={4}>
          <Paper sx={{ p: 3 }}>
            <Typography variant="h6" gutterBottom>
              Recent Activity
            </Typography>
            <Typography variant="body2" color="textSecondary" sx={{ mt: 2 }}>
              Recent sales and inventory updates will appear here
            </Typography>
          </Paper>
        </Grid>
      </Grid>
    </Box>
  );
}
