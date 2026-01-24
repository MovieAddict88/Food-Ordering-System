package com.fooddelivery.api;

import android.content.Context;

import com.fooddelivery.utils.SessionManager;

import java.io.IOException;

import okhttp3.Interceptor;
import okhttp3.Request;
import okhttp3.Response;

public class AuthInterceptor implements Interceptor {
    private final Context appContext;

    public AuthInterceptor(Context context) {
        this.appContext = context.getApplicationContext();
    }

    @Override
    public Response intercept(Chain chain) throws IOException {
        Request req = chain.request();
        String token = SessionManager.getToken(appContext);
        if (token != null && !token.trim().isEmpty()) {
            req = req.newBuilder()
                    .header("Authorization", "Bearer " + token)
                    .build();
        }
        return chain.proceed(req);
    }
}
