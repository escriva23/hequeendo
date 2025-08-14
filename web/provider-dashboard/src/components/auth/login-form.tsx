"use client"

import { useState, FormEvent, useEffect } from 'react';
import { useRouter } from 'next/navigation';
import { useAuth } from '../../contexts/AuthContext';
import { Button } from "@/components/ui/button"
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card"
import { Input } from "@/components/ui/input"
import { Label } from "@/components/ui/label"
import { Loader2 } from 'lucide-react';

// Define API URL with proper fallback
const getApiUrl = () => {
  // This will be replaced by webpack at build time
  const publicUrl = process.env.NEXT_PUBLIC_API_URL;
  
  // In development, default to localhost:8080/api if not set
  if (process.env.NODE_ENV === 'development' && !publicUrl) {
    console.warn('NEXT_PUBLIC_API_URL is not set. Using default development URL.');
    return 'http://localhost:8080/api';
  }
  
  // In production, this will throw if not set
  if (!publicUrl) {
    throw new Error('NEXT_PUBLIC_API_URL is not configured');
  }
  
  return publicUrl;
};

interface LoginResponse {
  user: any;
  token: string;
  message?: string;
}

export function LoginForm() {
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [error, setError] = useState('');
  const [isLoading, setIsLoading] = useState(false);
  const [isMounted, setIsMounted] = useState(false);
  const [apiUrl, setApiUrl] = useState<string>('');

  const { login } = useAuth();
  const router = useRouter();

  // Set mounted state and initialize API URL
  useEffect(() => {
    setIsMounted(true);
    try {
      const url = getApiUrl();
      setApiUrl(url);
      console.log('API URL:', url); // For debugging
    } catch (err) {
      console.error('Failed to initialize API URL:', err);
      setError('Application configuration error. Please contact support.');
    }
    return () => setIsMounted(false);
  }, []);

  const handleSubmit = async (event: FormEvent) => {
    event.preventDefault();
    
    if (!isMounted || !apiUrl) return;
    
    setError('');
    setIsLoading(true);

    try {
      const response = await fetch(`${apiUrl}/login`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        credentials: 'include',
        body: JSON.stringify({ 
          email: email.trim(),
          password: password.trim()
        }),
      });

      if (!response.ok) {
        const errorData = await response.json().catch(() => ({}));
        throw new Error(
          errorData.message || 
          `Login failed with status: ${response.status} ${response.statusText}`
        );
      }

      const data: LoginResponse = await response.json();

      if (!data.user || !data.token) {
        throw new Error('Invalid response format from server');
      }

      login(data.user, data.token);
      router.push('/dashboard');
      
    } catch (err) {
      const errorMessage = err instanceof Error ? err.message : 'An unexpected error occurred';
      setError(errorMessage);
      console.error('Login error:', err);
    } finally {
      if (isMounted) {
        setIsLoading(false);
      }
    }
  };

  if (!isMounted) {
    return (
      <div className="flex items-center justify-center min-h-[400px]">
        <Loader2 className="w-8 h-8 animate-spin" />
      </div>
    );
  }

  if (!apiUrl) {
    return (
      <Card className="w-full max-w-sm">
        <CardHeader>
          <CardTitle className="text-center text-red-500">Configuration Error</CardTitle>
          <CardDescription className="text-center">
            Unable to connect to the server. Please try again later or contact support.
          </CardDescription>
        </CardHeader>
      </Card>
    );
  }

  return (
    <Card className="w-full max-w-sm">
      <CardHeader className="space-y-1">
        <CardTitle className="text-2xl font-bold text-center">Provider Login</CardTitle>
        <CardDescription className="text-center">
          Enter your credentials to access your dashboard.
        </CardDescription>
      </CardHeader>
      <CardContent>
        <form onSubmit={handleSubmit} className="space-y-4">
          <div className="space-y-4">
            <div className="space-y-2">
              <Label htmlFor="email">Email</Label>
              <Input 
                id="email" 
                type="email" 
                placeholder="name@example.com" 
                required
                value={email}
                onChange={(e) => setEmail(e.target.value)}
                autoComplete="username"
                disabled={isLoading}
                aria-describedby="email-error"
              />
            </div>
            <div className="space-y-2">
              <div className="flex items-center">
                <Label htmlFor="password">Password</Label>
                <button 
                  type="button" 
                  className="ml-auto inline-block text-sm font-medium text-primary hover:underline"
                  onClick={() => router.push('/forgot-password')}
                  disabled={isLoading}
                >
                  Forgot password?
                </button>
              </div>
              <Input 
                id="password" 
                type="password" 
                required
                value={password}
                onChange={(e) => setPassword(e.target.value)}
                autoComplete="current-password"
                disabled={isLoading}
                aria-describedby="password-error"
              />
            </div>
            
            {error && (
              <div 
                id="form-error"
                className="p-3 text-sm text-red-600 bg-red-50 rounded-md"
                role="alert"
              >
                {error}
              </div>
            )}
          </div>
          
          <Button 
            type="submit" 
            className="w-full" 
            disabled={isLoading || !apiUrl}
            aria-busy={isLoading}
          >
            {isLoading ? (
              <>
                <Loader2 className="w-4 h-4 mr-2 animate-spin" />
                Logging in...
              </>
            ) : 'Login'}
          </Button>
        </form>
      </CardContent>
    </Card>
  );
}
