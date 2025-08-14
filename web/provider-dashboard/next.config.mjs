import dotenv from 'dotenv';

// This line forces the loading of your .env.local file
dotenv.config({ path: './.env.local' });

/** @type {import('next').NextConfig} */
const nextConfig = {
  // Your other Next.js config options can go here in the future
};

export default nextConfig;
