package com.fooddelivery.api.dto;

import com.fooddelivery.models.User;

public class AuthResponse {
    public boolean ok;
    public String error;
    public Data data;

    public static class Data {
        public String token;
        public User user;
    }
}
