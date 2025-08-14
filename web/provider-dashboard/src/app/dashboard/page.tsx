"use client";

import { useEffect } from 'react';
import { useRouter } from 'next/navigation';
import { useAuth } from '../../contexts/AuthContext';
import { Button } from "@/components/ui/button";

export default function DashboardPage() {
  const { user, logout, isLoading } = useAuth();
  const router = useRouter();

  useEffect(() => {
    if (!isLoading && !user) {
      router.push('/login');
    }
  }, [user, isLoading, router]);

  if (isLoading) {
    return <p>Loading session...</p>;
  }

  if (!user) {
    return null; // Or a redirecting message, as the useEffect will handle the push
  }

  return (
    <div className="flex flex-col items-center justify-center min-h-screen py-2">
      <h1 className="text-4xl font-bold mb-4">Welcome, {user.name}!</h1>
      <p className="text-lg mb-8">This is your protected dashboard.</p>
      <Button onClick={logout}>Logout</Button>
    </div>
  );
}
