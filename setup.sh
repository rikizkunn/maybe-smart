#!/bin/bash
# ============================================
# Smart Home IoT — Linux/macOS Setup Script
# ============================================
# Run: chmod +x setup.sh && ./setup.sh
# ============================================

set -e

CYAN='\033[0;36m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
NC='\033[0m'

echo ""
echo -e "${CYAN}============================================${NC}"
echo -e "${CYAN}  Smart Home IoT — Setup Script${NC}"
echo -e "${CYAN}============================================${NC}"
echo ""

# ── Check prerequisites ──────────────────────────────

missing=0

check_cmd() {
    if ! command -v "$1" &> /dev/null; then
        echo -e "  ${RED}[MISSING] $1${NC} — $2"
        missing=1
    else
        echo -e "  ${GREEN}[OK]${NC} $1 found"
    fi
}

check_cmd php "Install: sudo apt install php8.2-cli (Ubuntu) or brew install php (macOS)"
check_cmd composer "Install: https://getcomposer.org/download/"
check_cmd node "Install: https://nodejs.org/"
check_cmd npm "Comes with Node.js"
check_cmd mysql "Install: sudo apt install mysql-server (Ubuntu) or brew install mysql (macOS)"

echo ""

if [ "$missing" -eq 1 ]; then
    echo -e "${RED}  Install missing prerequisites and re-run this script.${NC}"
    exit 1
fi

# ── Step 1: Environment file ─────────────────────────

echo -e "${YELLOW}[1/6] Setting up environment file...${NC}"
if [ ! -f .env ]; then
    cp .env.example .env
    echo "  Created .env from .env.example"
    echo -e "  ${YELLOW}>> EDIT .env NOW with your credentials <<${NC}"
else
    echo "  .env already exists, skipping"
fi
echo ""

# ── Step 2: Database ─────────────────────────────────

echo -e "${YELLOW}[2/6] Database setup...${NC}"
echo "  Make sure MySQL is running and create the database:"
echo "    mysql -u root -p -e \"CREATE DATABASE IF NOT EXISTS smarthome_iot;\""
echo ""

# ── Step 3: PHP dependencies ─────────────────────────

echo -e "${YELLOW}[3/6] Installing PHP dependencies...${NC}"
composer install --no-interaction --prefer-dist
echo ""

# ── Step 4: Laravel setup ────────────────────────────

echo -e "${YELLOW}[4/6] Setting up Laravel...${NC}"
php artisan key:generate --force
php artisan vendor:publish --tag=sanctum-migrations 2>/dev/null || true
php artisan migrate --force
php artisan db:seed --force
php artisan storage:link 2>/dev/null || true
echo -e "  ${GREEN}[OK] Laravel configured${NC}"
echo ""

# ── Step 5: Frontend dependencies ────────────────────

echo -e "${YELLOW}[5/6] Installing frontend dependencies...${NC}"
cd frontend
npm install
cd ..
echo ""

# ── Step 6: Frontend .env ────────────────────────────

echo -e "${YELLOW}[6/6] Frontend environment...${NC}"
if [ ! -f frontend/.env ]; then
    cp frontend/.env.example frontend/.env
    echo "  Created frontend/.env"
else
    echo "  frontend/.env already exists"
fi
echo ""

# ── Done ─────────────────────────────────────────────

echo -e "${GREEN}============================================${NC}"
echo -e "${GREEN}  Setup complete!${NC}"
echo -e "${GREEN}============================================${NC}"
echo ""
echo "  Default login:"
echo "    Email:    admin@smarthome.local"
echo "    Password: password"
echo ""
echo "  Next steps:"
echo "    1. Edit .env with your database/MQTT/Telegram settings"
echo "    2. Start Mosquitto: sudo systemctl start mosquitto"
echo "    3. Run: ./start.sh"
echo ""
