package com.fooddelivery.db.dao;

import androidx.room.Dao;
import androidx.room.Insert;
import androidx.room.OnConflictStrategy;
import androidx.room.Query;

import com.fooddelivery.db.entities.CachedRestaurant;

import java.util.List;

@Dao
public interface RestaurantDao {

    @Query("SELECT * FROM restaurants ORDER BY name ASC")
    List<CachedRestaurant> list();

    @Insert(onConflict = OnConflictStrategy.REPLACE)
    void upsertAll(List<CachedRestaurant> restaurants);

    @Query("DELETE FROM restaurants")
    void clear();
}
