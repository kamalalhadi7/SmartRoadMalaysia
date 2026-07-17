package com.example.project;

import android.content.Intent;
import android.content.SharedPreferences;
import android.os.Bundle;
import android.util.Log;
import android.widget.ImageView;
import android.widget.TextView;

import androidx.appcompat.app.AppCompatActivity;

import com.android.volley.Request;
import com.android.volley.toolbox.StringRequest;
import com.android.volley.toolbox.Volley;
import com.bumptech.glide.Glide;
import com.google.android.material.button.MaterialButton;

import org.json.JSONException;
import org.json.JSONObject;

import java.util.HashMap;
import java.util.Map;

public class ProfileActivity extends AppCompatActivity {

    TextView txtFullNameDisplay, txtUsernameDisplay, txtEmailDisplay, txtTotalReports, txtResolvedReports;
    MaterialButton btnLogout, btnBack;

    String currentUsername;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_profile);

        txtFullNameDisplay = findViewById(R.id.txtFullNameDisplay);
        txtUsernameDisplay = findViewById(R.id.txtUsernameDisplay);
        txtEmailDisplay = findViewById(R.id.txtEmailDisplay);
        txtTotalReports = findViewById(R.id.txtTotalReports);
        txtResolvedReports = findViewById(R.id.txtResolvedReports);
        
        btnLogout = findViewById(R.id.btnLogout);
        btnBack = findViewById(R.id.btnBack);
        MaterialButton btnEditProfile = findViewById(R.id.btnEditProfile);

        SharedPreferences sp = getSharedPreferences("UserSession", MODE_PRIVATE);
        currentUsername = sp.getString("username", null);

        if (currentUsername == null) {
            finish();
            return;
        }

        // Initialize UI with session data first
        txtUsernameDisplay.setText(currentUsername);
        txtFullNameDisplay.setText(sp.getString("name", "User"));
        txtEmailDisplay.setText(sp.getString("email", "Email not set"));
        
        btnBack.setOnClickListener(v -> finish());

        btnEditProfile.setOnClickListener(v -> {
            Intent intent = new Intent(ProfileActivity.this, EditProfileActivity.class);
            startActivityForResult(intent, 101);
        });
        
        btnLogout.setOnClickListener(v -> {
            SharedPreferences.Editor editor = sp.edit();
            editor.clear();
            editor.apply();
            Intent intent = new Intent(ProfileActivity.this, LoginActivity.class);
            intent.setFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_CLEAR_TASK);
            startActivity(intent);
        });

        loadProfile(currentUsername);
    }

    @Override
    protected void onActivityResult(int requestCode, int resultCode, Intent data) {
        super.onActivityResult(requestCode, resultCode, data);
        if (requestCode == 101 && resultCode == RESULT_OK) {
            // Refresh session data as username might have changed
            SharedPreferences sp = getSharedPreferences("UserSession", MODE_PRIVATE);
            currentUsername = sp.getString("username", currentUsername);
            txtUsernameDisplay.setText(currentUsername);

            // Refresh profile after update
            loadProfile(currentUsername);
        }
    }

    private void loadProfile(String username) {
        String url = Config.BASE_URL + "get_profile.php";
        StringRequest request = new StringRequest(Request.Method.POST, url,
                response -> {
                    try {
                        JSONObject json = new JSONObject(response.trim());
                        if (json.getString("status").equals("success")) {
                            String name = json.optString("name", "");
                            String email = json.optString("email", "");
                            String total = json.optString("total_reports", "0");
                            String resolved = json.optString("resolved_reports", "0");

                            // Only update UI if values are not empty
                            if (!name.isEmpty()) txtFullNameDisplay.setText(name);
                            if (!email.isEmpty()) txtEmailDisplay.setText(email);
                            txtTotalReports.setText(total);
                            txtResolvedReports.setText(resolved);

                            // Update SharedPreferences with fresh data from DB
                            SharedPreferences sp = getSharedPreferences("UserSession", MODE_PRIVATE);
                            SharedPreferences.Editor editor = sp.edit();
                            if (!name.isEmpty()) editor.putString("name", name);
                            if (!email.isEmpty()) editor.putString("email", email);
                            editor.apply();
                        } else {
                            Log.e("Profile", "Server message: " + json.optString("message"));
                            // We don't overwrite UI here so the Google session data stays visible
                        }
                    } catch (JSONException e) {
                        Log.e("Profile", "JSON Error: " + e.getMessage());
                    }
                },
                error -> Log.e("Profile", "Load Error: " + error.getMessage())) {
            @Override
            protected Map<String, String> getParams() {
                Map<String, String> params = new HashMap<>();
                params.put("username", username);
                return params;
            }
        };
        VolleySingleton.getInstance(this).addToRequestQueue(request);
    }
}
