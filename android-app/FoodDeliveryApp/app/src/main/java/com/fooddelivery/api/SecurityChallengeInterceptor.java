package com.fooddelivery.api;

import java.io.IOException;

import okhttp3.Interceptor;
import okhttp3.Request;
import okhttp3.Response;

/**
 * Adds browser-like headers to improve compatibility with restrictive free hosting.
 * If the host returns an HTML security/challenge page, the app can surface a friendly error.
 */
public class SecurityChallengeInterceptor implements Interceptor {

    @Override
    public Response intercept(Chain chain) throws IOException {
        Request request = chain.request().newBuilder()
                .header("User-Agent", "Mozilla/5.0 (Linux; Android) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120 Mobile Safari/537.36")
                .header("Accept", "application/json,text/plain,*/*")
                .header("Accept-Language", "en-US,en;q=0.9")
                .build();

        Response response = chain.proceed(request);

        String contentType = response.header("Content-Type", "");
        if (contentType.contains("text/html")) {
            // Hosting is likely blocking non-browser clients.
            throw new IOException("Hosting security challenge detected (HTML response). Try a different host or enable HTTPS.");
        }

        return response;
    }
}
