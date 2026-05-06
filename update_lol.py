import requests
import mysql.connector

# [설정] 팀장님 데이터 정보
API_KEY = "RGAPI-f5c18336-fc0e-4fab-81b3-7f0966a83779"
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
            # 팀장님만의 고집 있는 점수 로직 (난이도와 공격력을 섞음)
            difficulty = info["info"]["difficulty"]
            attack = info["info"]["attack"]
            
            # 실시간 데이터 기반 점수 산출 (1~3티어 가공)
            calculated_tier = 1 if (difficulty + attack) > 12 else (2 if (difficulty + attack) > 7 else 3)

            # 3. DB 업데이트
            sql = "UPDATE champions SET tier = %s WHERE name = %s"
            cursor.execute(sql, (calculated_tier, name))
            
        conn.commit()
        print(f"--- 총 {len(champions)}명의 데이터 실시간 동기화 완료 ---")

    except Exception as e:
        print(f"오류 발생: {e}")
    finally:
        if "conn" in locals() and conn.is_connected():
            cursor.close()
            conn.close()

if __name__ == "__main__":
    update_champions()
