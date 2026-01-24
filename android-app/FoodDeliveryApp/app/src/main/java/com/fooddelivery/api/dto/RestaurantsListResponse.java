package com.fooddelivery.api.dto;

import com.fooddelivery.models.Restaurant;

import java.util.List;

public class RestaurantsListResponse {
    public boolean ok;
    public String error;
    public Data data;

    public static class Data {
        public int page;
        public int per_page;
        public List<Restaurant> restaurants;
    }
}
