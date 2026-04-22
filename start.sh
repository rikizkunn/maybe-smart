#!/bin/bash
# ============================================
# Smart Home IoT — Start All Services
# ============================================
# Run: chmod +x start.sh && ./start.sh
# Press Ctrl+C to stop all services
# ============================================

CYAN='\033[0;36m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m'

echo ""
echo -e "${CYAN}============================================${NC}"
echo -e "${CYAN}  Starting Smart Home IoT Services${NC}"
echo -e "${CYAN}============================================${NC}"
echo ""

# Trap Ctrl+C to kill all background processes
trap 'echo ""; echo "Stopping all services..."; kill $(jobs -p) 2>/dev/null; exit 0' SIGINT SIGTERM

# Start Laravel API server
echo -e "${YELLOW}  [1] Starting Laravel API server (port 8000)...${NC}"
php artisan serve &
sleep 2

# Start MQTT listener
echo -e "${YELLOW}  [2] Starting MQTT listener...${NC}"
php artisan mqtt:listen &
sleep 1

# Start Queue worker
echo -e "${YELLOW}  [3] Starting Queue worker...${NC}"
php artisan queue:work --queue=detections,notifications,default &
sleep 1

# Start React frontend
echo -e "${YELLOW}  [4] Starting React frontend (port 3000)...${NC}"
cd frontend && npm run dev &
cd ..

echo ""
echo -e "${GREEN}============================================${NC}"
echo -e "${GREEN}  All services running!${NC}"
echo -e "${GREEN}============================================${NC}"
echo ""
echo -e "  Laravel API:  ${CYAN}http://localhost:8000${NC}"
echo -e "  React App:    ${CYAN}http://localhost:3000${NC}"
echo ""
echo -e "  Press Ctrl+C to stop all services."
echo ""

# Wait for all background processes
wait
