import React from 'react';
import { Navigate, useLocation } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';

interface AuthenticatedRouteProps {
  children: React.ReactNode;
}

export const AuthenticatedRoute: React.FC<AuthenticatedRouteProps> = ({ children }) => {
  const { isAuthenticated, loading } = useAuth();
  const location = useLocation();

  if (loading) {
    return (
      <div className="min-h-screen flex items-center justify-center">
        <div className="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600"></div>
      </div>
    );
  }

  // If user is already authenticated, redirect to dashboard
  // But only if they're not in the middle of a login/register process
  if (isAuthenticated) {
    // Check if we came from a login/register form submission
    const isFromAuthForm = location.state?.fromAuth;
    if (isFromAuthForm) {
      // Allow the form's navigation to handle the redirect
      return <>{children}</>;
    }
    return <Navigate to="/dashboard" replace />;
  }

  // If not authenticated, show the auth page (login/register)
  return <>{children}</>;
};