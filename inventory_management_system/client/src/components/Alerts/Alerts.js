import React, { useEffect } from 'react';
import {
  Box,
  Typography,
  Paper,
  List,
  ListItem,
  ListItemText,
  ListItemIcon,
  Chip,
  IconButton,
  Button,
  Alert as MuiAlert,
} from '@mui/material';
import WarningIcon from '@mui/icons-material/Warning';
import InfoIcon from '@mui/icons-material/Info';
import ErrorIcon from '@mui/icons-material/Error';
import CheckCircleIcon from '@mui/icons-material/CheckCircle';
import DoneAllIcon from '@mui/icons-material/DoneAll';
import { useAlerts } from '../../hooks/useAlerts';
import { format } from 'date-fns';

export default function Alerts() {
  const { alerts, loading, markAsRead, markAllAsRead } = useAlerts();

  const getSeverityIcon = (severity) => {
    switch (severity) {
      case 'error':
        return <ErrorIcon color="error" />;
      case 'warning':
        return <WarningIcon color="warning" />;
      case 'info':
        return <InfoIcon color="info" />;
      default:
        return <InfoIcon />;
    }
  };

  const getSeverityColor = (severity) => {
    switch (severity) {
      case 'error':
        return 'error';
      case 'warning':
        return 'warning';
      case 'info':
        return 'info';
      default:
        return 'default';
    }
  };

  const unreadAlerts = alerts.filter(alert => !alert.is_read);
  const readAlerts = alerts.filter(alert => alert.is_read);

  return (
    <Box>
      <Box display="flex" justifyContent="space-between" alignItems="center" mb={3}>
        <Typography variant="h4">Alerts & Notifications</Typography>
        {unreadAlerts.length > 0 && (
          <Button
            variant="outlined"
            startIcon={<DoneAllIcon />}
            onClick={markAllAsRead}
          >
            Mark All as Read
          </Button>
        )}
      </Box>

      {unreadAlerts.length === 0 && readAlerts.length === 0 && !loading && (
        <MuiAlert severity="info">No alerts available</MuiAlert>
      )}

      {unreadAlerts.length > 0 && (
        <Paper sx={{ mb: 3 }}>
          <Box sx={{ p: 2, bgcolor: 'primary.light', color: 'primary.contrastText' }}>
            <Typography variant="h6">
              Unread Alerts ({unreadAlerts.length})
            </Typography>
          </Box>
          <List>
            {unreadAlerts.map((alert) => (
              <ListItem
                key={alert.id}
                secondaryAction={
                  <IconButton
                    edge="end"
                    onClick={() => markAsRead(alert.id)}
                  >
                    <CheckCircleIcon />
                  </IconButton>
                }
              >
                <ListItemIcon>
                  {getSeverityIcon(alert.severity)}
                </ListItemIcon>
                <ListItemText
                  primary={
                    <Box display="flex" alignItems="center" gap={1}>
                      <Typography variant="body1">{alert.message}</Typography>
                      <Chip
                        label={alert.alert_type}
                        size="small"
                        color={getSeverityColor(alert.severity)}
                      />
                    </Box>
                  }
                  secondary={
                    <Typography variant="caption" color="textSecondary">
                      {format(new Date(alert.created_at), 'PPp')}
                      {alert.product_name && ` • ${alert.product_name}`}
                    </Typography>
                  }
                />
              </ListItem>
            ))}
          </List>
        </Paper>
      )}

      {readAlerts.length > 0 && (
        <Paper>
          <Box sx={{ p: 2, bgcolor: 'grey.200' }}>
            <Typography variant="h6">
              Read Alerts ({readAlerts.length})
            </Typography>
          </Box>
          <List>
            {readAlerts.map((alert) => (
              <ListItem key={alert.id}>
                <ListItemIcon>
                  {getSeverityIcon(alert.severity)}
                </ListItemIcon>
                <ListItemText
                  primary={
                    <Box display="flex" alignItems="center" gap={1}>
                      <Typography variant="body1" sx={{ opacity: 0.7 }}>
                        {alert.message}
                      </Typography>
                      <Chip
                        label={alert.alert_type}
                        size="small"
                        color={getSeverityColor(alert.severity)}
                        variant="outlined"
                      />
                    </Box>
                  }
                  secondary={
                    <Typography variant="caption" color="textSecondary">
                      {format(new Date(alert.created_at), 'PPp')}
                      {alert.product_name && ` • ${alert.product_name}`}
                    </Typography>
                  }
                />
              </ListItem>
            ))}
          </List>
        </Paper>
      )}
    </Box>
  );
}
