package com.fooddelivery.utils;

import android.content.Context;
import android.content.SharedPreferences;

public final class CurrencyManager {
    private static final String PREFS = "fds_prefs";
    private static final String KEY_CURRENCY = "currency";

    private CurrencyManager() {}

    public static String getCurrency(Context context) {
        SharedPreferences sp = context.getSharedPreferences(PREFS, Context.MODE_PRIVATE);
        String cur = sp.getString(KEY_CURRENCY, "PHP");
        return cur == null || cur.trim().isEmpty() ? "PHP" : cur;
    }

    public static void setCurrency(Context context, String currency) {
        SharedPreferences sp = context.getSharedPreferences(PREFS, Context.MODE_PRIVATE);
        sp.edit().putString(KEY_CURRENCY, currency).apply();
    }
}
