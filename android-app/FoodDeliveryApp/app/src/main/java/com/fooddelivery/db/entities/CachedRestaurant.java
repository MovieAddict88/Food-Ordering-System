package com.fooddelivery.db.entities;

import androidx.room.Entity;
import androidx.room.PrimaryKey;

@Entity(tableName = "restaurants")
public class CachedRestaurant {
    @PrimaryKey
    public int id;
    public String name;
    public String address;
    public String imagePath;
    public long cachedAt;
}
