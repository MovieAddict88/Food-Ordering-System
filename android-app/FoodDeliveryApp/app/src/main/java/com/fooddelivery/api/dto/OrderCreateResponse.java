package com.fooddelivery.api.dto;

public class OrderCreateResponse {
    public boolean ok;
    public String error;
    public Data data;

    public static class Data {
        public int order_id;
        public Pricing pricing;
        public Payment payment;
    }

    public static class Pricing {
        public double subtotal;
        public double delivery_fee;
        public double tax;
        public double total;
        public String currency;
        public double distance_km;
    }

    public static class Payment {
        public String provider;
        public String status;
        public String client_secret;
    }
}
