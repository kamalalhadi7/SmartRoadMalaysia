package com.example.project;

import android.content.Intent;
import android.content.SharedPreferences;
import android.os.Bundle;
import android.view.View;
import android.widget.TextView;
import androidx.appcompat.app.AppCompatActivity;

import com.google.android.gms.auth.api.signin.GoogleSignIn;
import com.google.android.gms.auth.api.signin.GoogleSignInClient;
import com.google.android.gms.auth.api.signin.GoogleSignInOptions;

public class HomeActivity extends AppCompatActivity {

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_home);

        TextView txtUsername = findViewById(R.id.txtUsername);
        View btnLogout = findViewById(R.id.btnLogout);

        SharedPreferences sp = getSharedPreferences("UserSession", MODE_PRIVATE);
        String username = sp.getString("username", "Guest");

        // Clean up display name (remove @gmail.com if present)
        String displayName = username;
        if (username.contains("@")) {
            displayName = username.split("@")[0];
        }
        txtUsername.setText(displayName);

        // Map Card Click
        findViewById(R.id.cardMap).setOnClickListener(v -> {
            startActivity(new Intent(this, MapsActivity.class));
        });

        // Report Card Click
        findViewById(R.id.cardReport).setOnClickListener(v -> {
            startActivity(new Intent(this, ReportHazardActivity.class));
        });

        // Profile Card Click
        findViewById(R.id.cardProfile).setOnClickListener(v -> {
            startActivity(new Intent(this, ProfileActivity.class));
        });

        // About Card Click
        findViewById(R.id.cardAbout).setOnClickListener(v -> {
            startActivity(new Intent(this, AboutActivity.class));
        });

        // Logout
        btnLogout.setOnClickListener(v -> {
            logoutUser();
        });
    }

    private void logoutUser() {
        // Clear SharedPreferences
        SharedPreferences sp = getSharedPreferences("UserSession", MODE_PRIVATE);
        sp.edit().clear().apply();

        // Sign out from Google if applicable
        GoogleSignInOptions gso = new GoogleSignInOptions.Builder(GoogleSignInOptions.DEFAULT_SIGN_IN).build();
        GoogleSignInClient mGoogleSignInClient = GoogleSignIn.getClient(this, gso);
        mGoogleSignInClient.signOut().addOnCompleteListener(task -> {
            // Redirect to Login
            Intent intent = new Intent(HomeActivity.this, LoginActivity.class);
            intent.setFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_CLEAR_TASK);
            startActivity(intent);
            finish();
        });
    }

    @Override
    protected void onResume() {
        super.onResume();
        refreshUI();
    }

    private void refreshUI() {
        TextView txtUsername = findViewById(R.id.txtUsername);
        SharedPreferences sp = getSharedPreferences("UserSession", MODE_PRIVATE);
        String username = sp.getString("username", "Guest");

        String displayName = username;
        if (username.contains("@")) {
            displayName = username.split("@")[0];
        }
        txtUsername.setText(displayName);
    }
}
