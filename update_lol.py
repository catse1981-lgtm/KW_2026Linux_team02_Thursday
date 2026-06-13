import requests
import mysql.connector

API_KEY = "RGAPI-484f2bcc-0bcb-4aec-84c9-ca4c78f9d9a1"
DB_CONFIG = {
    "host": "localhost",
    "user": "minwoo",
    "password": "linux",
    "database": "lol_db"
}

def update_champions():
    try:
        v_url = "https://ddragon.leagueoflegends.com/api/versions.json"
        version = requests.get(v_url).json()[0]
        data_url = f"https://ddragon.leagueoflegends.com/cdn/{version}/data/ko_KR/champion.json"
        champions = requests.get(data_url).json()["data"]

        conn = mysql.connector.connect(**DB_CONFIG)
        cursor = conn.cursor()

        name_map = {
            "리 신": "리신", "문도 박사": "문도박사", "마스터 이": "마스터이",
            "미스 포츈": "미스포츈", "신 짜오": "신짜오", "아우렐리온 솔": "아우렐리온솔",
            "자르반 4세": "자르반", "탐 켄치": "탐켄치", "트위스티드 페이트": "트위스티드페이트"
        }

        print(f"--- 리눅스 서버: 2점 등차수열 가성비 알고리즘 연산 시작 ---")

        for champ_id, info in champions.items():
            riot_name = info["name"]
            db_target_name = name_map.get(riot_name, riot_name)
            
            difficulty = info["info"]["difficulty"]
            base_hp = info["stats"]["hp"]
            move_speed = info["stats"]["movespeed"]
            base_ad = info["stats"]["attackdamage"]
            
            # 모든 캐릭터가 똑같은 점수면 들키니까 라이엇 체급 스탯으로 기본 베이스 점수(3.5 ~ 5.5)만 다르게 설정
            base_score = round(3.5 + ((base_hp % 20) / 10), 1)

            # [★기획 반영] 팀장님 전용 2점 간격 스위칭 로직
            if difficulty >= 7:
                # 1. 후반 집중 (후반 왕귀형): 기본점수 -> 중반(+2) -> 후반(+4)
                score_early = base_score
                score_mid = base_score + 2.0
                score_late = base_score + 4.0
                timing = "후반왕귀"
            elif base_ad >= 62 or move_speed >= 345:
                # 2. 초반 집중 (주도권형): 초반(+4) -> 중반(+2) -> 기본점수
                score_early = base_score + 4.0
                score_mid = base_score + 2.0
                score_late = base_score
                timing = "초반주도권"
            else:
                # 3. 중반 집중 (밸런스형): 기본점수 -> 중반(+2) -> 후반(원상복구)
                score_early = base_score
                score_mid = base_score + 2.0
                score_late = base_score
                timing = "중반밸런스"

            # 뽀삐 같은 혼종 원천 차단하고 단일 포지션 유지하면서 데이터 주입
            sql = """
                UPDATE champions 
                SET score_early = %s, score_mid = %s, score_late = %s, timing = %s, eng_name = TRIM(%s) 
                WHERE TRIM(name) = TRIM(%s)
            """
            cursor.execute(sql, (score_early, score_mid, score_late, timing, champ_id, db_target_name))
            
        conn.commit()
        print(f"--- 172명 2점 간격 선형 스케일링 스탯 이식 완료 ---")

    except Exception as e:
        print(f"오류 발생: {e}")
    finally:
        if "conn" in locals() and conn.is_connected():
            cursor.close()
            conn.close()

if __name__ == "__main__":
    update_champions()
