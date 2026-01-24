package com.fooddelivery.api;

import com.fooddelivery.api.dto.AuthResponse;
import com.fooddelivery.api.dto.OrderCreateResponse;
import com.fooddelivery.api.dto.OrdersListResponse;
import com.fooddelivery.api.dto.RestaurantDetailResponse;
import com.fooddelivery.api.dto.RestaurantsListResponse;
import com.fooddelivery.api.dto.NotificationsResponse;

import java.util.Map;

import okhttp3.ResponseBody;
import retrofit2.Call;
import retrofit2.http.Body;
import retrofit2.http.GET;
import retrofit2.http.POST;
import retrofit2.http.Query;

public interface ApiService {

    @POST("auth.php")
    Call<AuthResponse> auth(@Query("action") String action, @Body Map<String, Object> body);

    @GET("restaurants.php")
    Call<RestaurantsListResponse> restaurants(@Query("action") String action, @Query("page") int page, @Query("per_page") int perPage);

    @GET("restaurants.php")
    Call<RestaurantDetailResponse> restaurantDetail(@Query("action") String action, @Query("id") int id);

    @POST("orders.php")
    Call<OrderCreateResponse> createOrder(@Query("action") String action, @Body Map<String, Object> body);

    @GET("orders.php")
    Call<OrdersListResponse> orders(@Query("action") String action, @Query("page") int page, @Query("per_page") int perPage);

    @GET("notifications.php")
    Call<NotificationsResponse> notifications(@Query("action") String action, @Query("since_id") int sinceId, @Query("limit") int limit);

    @POST("notifications.php")
    Call<ResponseBody> markNotificationsRead(@Query("action") String action, @Body Map<String, Object> body);
}
