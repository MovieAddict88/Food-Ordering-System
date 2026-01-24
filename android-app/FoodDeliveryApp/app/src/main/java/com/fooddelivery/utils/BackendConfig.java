package com.fooddelivery.utils;

import android.content.Context;
import android.content.SharedPreferences;

public final class BackendConfig {
    private static final String PREFS = "fds_prefs";
    private static final String KEY_BASE_URL = "base_url";

    private BackendConfig() {}

    public static String getBaseUrl(Context context) {
        SharedPreferences sp = context.getSharedPreferences(PREFS, Context.MODE_PRIVATE);
        String base = sp.getString(KEY_BASE_URL, "");
        if (base == null || base.trim().isEmpty()) {
            return "https://example.com/";
        }
        return normalizeBaseUrl(base);
    }

    public static void setBaseUrl(Context context, String baseUrl) {
        SharedPreferences sp = context.getSharedPreferences(PREFS, Context.MODE_PRIVATE);
        sp.edit().putString(KEY_BASE_URL, normalizeBaseUrl(baseUrl)).apply();
    }

    public static String getApiBaseUrl(Context context) {
        String base = getBaseUrl(context);
        if (!base.endsWith("/")) {
            base += "/";
        }
        return base + "api/v1/";
    }

    private static String normalizeBaseUrl(String url) {
        String u = url.trim();
        if (!u.startsWith("http://") && !u.startsWith("https://")) {
            u = "https://" + u;
        }
        if (!u.endsWith("/")) {
            u += "/";
        }
        return u;
    }
}
