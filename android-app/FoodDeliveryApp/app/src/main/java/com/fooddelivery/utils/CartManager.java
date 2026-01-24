package com.fooddelivery.utils;

import com.fooddelivery.models.CartItem;
import com.fooddelivery.models.MenuItem;

import java.util.ArrayList;
import java.util.Collections;
import java.util.List;

public final class CartManager {
    private static final List<CartItem> items = new ArrayList<>();
    private static int restaurantId = 0;
    private static int branchId = 0;

    private CartManager() {}

    public static void setRestaurantContext(int restaurantIdValue, int branchIdValue) {
        if (restaurantId != restaurantIdValue) {
            clear();
        }
        restaurantId = restaurantIdValue;
        branchId = branchIdValue;
    }

    public static int getRestaurantId() {
        return restaurantId;
    }

    public static int getBranchId() {
        return branchId;
    }

    public static void add(MenuItem item) {
        for (CartItem ci : items) {
            if (ci.menuItemId == item.id) {
                ci.qty += 1;
                return;
            }
        }
        CartItem ci = new CartItem();
        ci.menuItemId = item.id;
        ci.name = item.name;
        ci.price = item.price;
        ci.currency = item.currency;
        ci.qty = 1;
        items.add(ci);
    }

    public static List<CartItem> getItems() {
        return Collections.unmodifiableList(items);
    }

    public static void clear() {
        items.clear();
        restaurantId = 0;
        branchId = 0;
    }

    public static double subtotal() {
        double s = 0;
        for (CartItem ci : items) {
            s += ci.price * ci.qty;
        }
        return s;
    }
}
