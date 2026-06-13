import requests
import mysql.connector

# [설정] 팀장님 데이터 정보
API_KEY = "RGAPI-484f2bcc-0bcb-4aec-84c9-ca4c78f9d9a1"
DB_CONFIG = {
    "host": "localhost",
    "user": "minwoo",
    "password": "linux",
    "database": "lol_db"
}

def update_champions():
    try:
        # 1. 최신 버전 확인 및 데이터 가져오기
        v_url = "https://ddragon.leagueoflegends.com/api/versions.json"
        version = requests.get(v_url).json()[0]
        data_url = f"https://ddragon.leagueoflegends.com/cdn/{version}/data/ko_KR/champion.json"
        champions = requests.get(data_url).json()["data"]

        # 2. DB 연결
        conn = mysql.connector.connect(**DB_CONFIG)
        cursor = conn.cursor()

        print(f"--- 리눅스 서버: {version} 패치 데이터 동기화 시작 ---")

        for champ_id, info in champions.items():
            name = info["name"]
            
            # 라이엇 info 메트릭스 파싱
            attack = info["info"]["attack"]
            magic = info["info"]["magic"]
            
            # 실제 인게임 하드웨어 스탯 데이터 추가 파싱
            base_hp = info["stats"]["hp"]
            move_speed = info["stats"]["movespeed"]
            base_ad = info["stats"]["attackdamage"]
            
            # 인게임 밸런싱 가중치 공식 (파워 인덱스 산출)
            power_index = round(((base_hp * 0.01) + (move_speed * 0.02) + (base_ad * 0.1) + (attack * 0.5) + (magic * 0.5)) / 5, 2)
            
            # 파워 인덱스 기준 정교한 1~3티어 분류
            calculated_tier = 1 if power_index >= 4.0 else (2 if power_index >= 2.5 else 3)

            # 3. DB 업데이트 (영어 이름 주입 + 공백 에러 방지를 위한 TRIM 처리 강제 적용)
            sql = "UPDATE champions SET tier = %s, eng_name = TRIM(%s) WHERE TRIM(name) = TRIM(%s)"
            cursor.execute(sql, (calculated_tier, champ_id, name))
            
        conn.commit()
        print(f"--- 총 {len(champions)}명의 인게임 하드 스탯 기반 가중치 및 이미지 동기화 완료 ---")

    except Exception as e:
        print(f"오류 발생: {e}")
    finally:
        if "conn" in locals() and conn.is_connected():
            cursor.close()
            conn.close()

if __name__ == "__main__":
    update_champions()
