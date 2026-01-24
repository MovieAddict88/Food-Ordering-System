package com.fooddelivery.api.dto;

import com.fooddelivery.models.Branch;
import com.fooddelivery.models.MenuItem;
import com.fooddelivery.models.Restaurant;

import java.util.List;

public class RestaurantDetailResponse {
    public boolean ok;
    public String error;
    public Data data;

    public static class Data {
        public Restaurant restaurant;
        public List<Branch> branches;
        public List<MenuItem> menu_items;
    }
}
