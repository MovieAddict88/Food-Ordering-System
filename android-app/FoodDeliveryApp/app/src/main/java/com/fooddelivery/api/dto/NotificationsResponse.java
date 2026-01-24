package com.fooddelivery.api.dto;

import java.util.List;

public class NotificationsResponse {
    public boolean ok;
    public String error;
    public Data data;

    public static class Data {
        public List<NotificationItem> notifications;
    }

    public static class NotificationItem {
        public int id;
        public String title;
        public String body;
        public int is_read;
        public String created_at;
    }
}
