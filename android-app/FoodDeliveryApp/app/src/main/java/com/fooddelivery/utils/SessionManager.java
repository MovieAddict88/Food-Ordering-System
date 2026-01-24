package com.fooddelivery.utils;

import android.content.Context;

import android.content.SharedPreferences;

import androidx.security.crypto.EncryptedSharedPreferences;
import androidx.security.crypto.MasterKey;

import java.io.IOException;
import java.security.GeneralSecurityException;

public final class SessionManager {
    private static final String PREFS = "fds_secure";
    private static final String KEY_TOKEN = "token";

    private SessionManager() {}

    public static void saveToken(Context context, String token) {
        try {
            SharedPreferences sp = securePrefs(context);
            sp.edit().putString(KEY_TOKEN, token).apply();
        } catch (Exception ignored) {}
    }

    public static String getToken(Context context) {
        try {
            return securePrefs(context).getString(KEY_TOKEN, null);
        } catch (Exception ignored) {
            return null;
        }
    }

    public static void clear(Context context) {
        try {
            securePrefs(context).edit().clear().apply();
        } catch (Exception ignored) {}
    }

    private static SharedPreferences securePrefs(Context context) throws GeneralSecurityException, IOException {
        MasterKey key = new MasterKey.Builder(context)
                .setKeyScheme(MasterKey.KeyScheme.AES256_GCM)
                .build();

        return EncryptedSharedPreferences.create(
                context,
                PREFS,
                key,
                EncryptedSharedPreferences.PrefKeyEncryptionScheme.AES256_SIV,
                EncryptedSharedPreferences.PrefValueEncryptionScheme.AES256_GCM
        );
    }
}
