import { useState, useEffect } from 'react';
import axios from 'axios';

const API_URL = process.env.REACT_APP_API_URL || 'http://localhost:5000/api';

export function useAlerts() {
  const [alerts, setAlerts] = useState([]);
  const [unreadCount, setUnreadCount] = useState(0);
  const [loading, setLoading] = useState(true);

  const fetchAlerts = async () => {
    try {
      const response = await axios.get(`${API_URL}/alerts`);
      setAlerts(response.data);
    } catch (error) {
      console.error('Error fetching alerts:', error);
    } finally {
      setLoading(false);
    }
  };

  const fetchUnreadCount = async () => {
    try {
      const response = await axios.get(`${API_URL}/alerts/unread-count`);
      setUnreadCount(response.data.unread_count);
    } catch (error) {
      console.error('Error fetching unread count:', error);
    }
  };

  useEffect(() => {
    fetchAlerts();
    fetchUnreadCount();
    
    const interval = setInterval(() => {
      fetchUnreadCount();
    }, 30000); // Refresh every 30 seconds

    return () => clearInterval(interval);
  }, []);

  const markAsRead = async (alertId) => {
    try {
      await axios.put(`${API_URL}/alerts/${alertId}/read`);
      setAlerts(alerts.map(alert => 
        alert.id === alertId ? { ...alert, is_read: 1 } : alert
      ));
      fetchUnreadCount();
    } catch (error) {
      console.error('Error marking alert as read:', error);
    }
  };

  const markAllAsRead = async () => {
    try {
      await axios.put(`${API_URL}/alerts/read-all`);
      setAlerts(alerts.map(alert => ({ ...alert, is_read: 1 })));
      fetchUnreadCount();
    } catch (error) {
      console.error('Error marking all alerts as read:', error);
    }
  };

  return {
    alerts,
    unreadCount,
    loading,
    fetchAlerts,
    markAsRead,
    markAllAsRead,
    refresh: () => {
      fetchAlerts();
      fetchUnreadCount();
    },
  };
}
