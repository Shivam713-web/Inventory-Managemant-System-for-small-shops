import React, { useState, useEffect } from 'react';
import {
  Box,
  Typography,
  Table,
  TableBody,
  TableCell,
  TableContainer,
  TableHead,
  TableRow,
  Paper,
  Chip,
  TextField,
  Button,
  Dialog,
  DialogTitle,
  DialogContent,
  DialogActions,
  Tabs,
  Tab,
} from '@mui/material';
import WarningIcon from '@mui/icons-material/Warning';
import InventoryIcon from '@mui/icons-material/Inventory';
import axios from 'axios';

const API_URL = process.env.REACT_APP_API_URL || 'http://localhost:5000/api';

export default function Inventory() {
  const [inventory, setInventory] = useState([]);
  const [lowStock, setLowStock] = useState([]);
  const [overstock, setOverstock] = useState([]);
  const [loading, setLoading] = useState(true);
  const [tab, setTab] = useState(0);
  const [open, setOpen] = useState(false);
  const [selectedItem, setSelectedItem] = useState(null);
  const [quantity, setQuantity] = useState('');

  useEffect(() => {
    fetchInventory();
  }, []);

  const fetchInventory = async () => {
    try {
      const [all, low, over] = await Promise.all([
        axios.get(`${API_URL}/inventory`),
        axios.get(`${API_URL}/inventory/low-stock`),
        axios.get(`${API_URL}/inventory/overstock`),
      ]);
      setInventory(all.data);
      setLowStock(low.data);
      setOverstock(over.data);
    } catch (error) {
      console.error('Error fetching inventory:', error);
    } finally {
      setLoading(false);
    }
  };

  const handleUpdateQuantity = (item) => {
    setSelectedItem(item);
    setQuantity(item.quantity.toString());
    setOpen(true);
  };

  const handleSaveQuantity = async () => {
    try {
      await axios.put(`${API_URL}/inventory/${selectedItem.id}`, {
        quantity: parseInt(quantity),
      });
      fetchInventory();
      setOpen(false);
    } catch (error) {
      console.error('Error updating inventory:', error);
    }
  };

  const getStockStatus = (item) => {
    if (item.quantity <= item.min_stock_level) {
      return { label: 'Low Stock', color: 'error', icon: <WarningIcon /> };
    }
    if (item.quantity >= item.max_stock_level) {
      return { label: 'Overstock', color: 'warning' };
    }
    return { label: 'Normal', color: 'success' };
  };

  const currentData = tab === 0 ? inventory : tab === 1 ? lowStock : overstock;

  return (
    <Box>
      <Typography variant="h4" gutterBottom>
        Inventory Management
      </Typography>

      <Tabs value={tab} onChange={(e, newValue) => setTab(newValue)} sx={{ mb: 2 }}>
        <Tab label={`All Items (${inventory.length})`} />
        <Tab label={`Low Stock (${lowStock.length})`} icon={<WarningIcon />} iconPosition="start" />
        <Tab label={`Overstock (${overstock.length})`} />
      </Tabs>

      <TableContainer component={Paper}>
        <Table>
          <TableHead>
            <TableRow>
              <TableCell>Product</TableCell>
              <TableCell>SKU</TableCell>
              <TableCell>Current Stock</TableCell>
              <TableCell>Min Level</TableCell>
              <TableCell>Max Level</TableCell>
              <TableCell>Location</TableCell>
              <TableCell>Status</TableCell>
              <TableCell>Actions</TableCell>
            </TableRow>
          </TableHead>
          <TableBody>
            {currentData.map((item) => {
              const status = getStockStatus(item);
              return (
                <TableRow key={item.id}>
                  <TableCell>{item.product_name}</TableCell>
                  <TableCell>{item.sku}</TableCell>
                  <TableCell>{item.quantity}</TableCell>
                  <TableCell>{item.min_stock_level}</TableCell>
                  <TableCell>{item.max_stock_level}</TableCell>
                  <TableCell>{item.location || '-'}</TableCell>
                  <TableCell>
                    <Chip
                      label={status.label}
                      color={status.color}
                      size="small"
                      icon={status.icon}
                    />
                  </TableCell>
                  <TableCell>
                    <Button
                      size="small"
                      onClick={() => handleUpdateQuantity(item)}
                    >
                      Update
                    </Button>
                  </TableCell>
                </TableRow>
              );
            })}
          </TableBody>
        </Table>
      </TableContainer>

      <Dialog open={open} onClose={() => setOpen(false)}>
        <DialogTitle>Update Inventory Quantity</DialogTitle>
        <DialogContent>
          <Typography variant="body2" color="textSecondary" gutterBottom>
            Product: {selectedItem?.product_name}
          </Typography>
          <TextField
            label="Quantity"
            type="number"
            fullWidth
            value={quantity}
            onChange={(e) => setQuantity(e.target.value)}
            sx={{ mt: 2 }}
          />
        </DialogContent>
        <DialogActions>
          <Button onClick={() => setOpen(false)}>Cancel</Button>
          <Button onClick={handleSaveQuantity} variant="contained">Save</Button>
        </DialogActions>
      </Dialog>
    </Box>
  );
}
