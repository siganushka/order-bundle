# 从 1.2 升级到 1.3

## 实体

- `Entity\Order`、`Entity\OrderItem`、`Entity\OrderAdjustment` 改为映射超类（`Abstract*`），需要项目自行继承：

  ```php
  // ./src/Entity/Order.php

  namespace App\Entity;

  use Doctrine\ORM\Mapping as ORM;
  use Siganushka\OrderBundle\Entity\AbstractOrder;

  #[ORM\Entity]
  class Order extends AbstractOrder
  {
  }
  ```

  ```php
  // ./src/Entity/OrderItem.php

  namespace App\Entity;

  use Doctrine\ORM\Mapping as ORM;
  use Siganushka\OrderBundle\Entity\AbstractOrderItem;

  #[ORM\Entity]
  class OrderItem extends AbstractOrderItem
  {
  }
  ```

  ```php
  // ./src/Entity/OrderAdjustment.php

  namespace App\Entity;

  use Doctrine\ORM\Mapping as ORM;
  use Siganushka\OrderBundle\Entity\AbstractOrderAdjustment;

  #[ORM\Entity]
  class OrderAdjustment extends AbstractOrderAdjustment
  {
  }
  ```

## 配置

- 三个配置项均为必填，未配置会导致容器编译失败；`order_adjustment_class` 为 1.3 新增：

  ```yaml
  # ./config/packages/siganushka_order.yaml

  siganushka_order:
      order_class: App\Entity\Order
      order_item_class: App\Entity\OrderItem
      order_adjustment_class: App\Entity\OrderAdjustment
  ```

- 订单条目的商品资源关联以接口映射，必须为接口指定具体实体，否则 Doctrine 加载映射时报 `Class "...\OrderItemSubjectInterface" does not exist`：

  ```yaml
  # ./config/packages/doctrine.yaml

  doctrine:
      orm:
          resolve_target_entities:
              Siganushka\OrderBundle\Model\OrderItemSubjectInterface: App\Entity\ProductVariant
  ```

## 商品资源契约

- `Model\OrderItemSubjectData` 更名为 `Model\OrderItemSubjectSnapshot`（`final`）
- `OrderItemSubjectInterface` 的方法拆分，原 `createForOrderItem(int $quantity)` 需替换为：

  ```php
  use Siganushka\OrderBundle\Model\OrderItemSubjectInterface;
  use Siganushka\OrderBundle\Model\OrderItemSubjectSnapshot;

  class ProductVariant implements OrderItemSubjectInterface
  {
      public function getSubjectIdentifier(): int|string
      {
          return $this->id;
      }

      public function getSubjectSnapshot(int $quantity): OrderItemSubjectSnapshot
      {
          return new OrderItemSubjectSnapshot(
              title: $this->getTitle(),
              price: $this->getPrice(),
              subtitle: $this->getSubtitle(),
              img: $this->getImg(),
          );
      }
  }
  ```

- 商品资源不再需要实现 `ResourceInterface` / `ResourceTrait`

## 数量限额

- 新增 `Model\LimitableInterface`，`getQuantityLimit()` 返回 `Model\QuantityLimit`：

  ```php
  use Siganushka\OrderBundle\Model\LimitableInterface;
  use Siganushka\OrderBundle\Model\QuantityLimit;

  class ProductVariant implements LimitableInterface
  {
      public function getQuantityLimit(): ?QuantityLimit
      {
          // 单行最多 10 件
          return QuantityLimit::perItem(max: 10);

          // 或：同一 groupKey 合计最多 10 件
          // return QuantityLimit::perGroup($this->getProduct()->getId(), max: 10);
      }
  }
  ```

- 按组限额在 `OrderType` 校验整个条目集合时汇总计算，按行限额在 `OrderItemType` 校验

## 金额与库存

- 订单金额（`itemsTotal`、`adjustmentsTotal`、`total`）改为 `preFlush` 自动重算，无需手工调用
- 库存扣减要求外层存在事务，且按确定性顺序加锁，事务请使用 `EntityManager::wrapInTransaction()` 包裹
- 库存不足时抛出 `OutOfStockException`，经控制器转换为 `409 Conflict`

## 接口

- 订单列表 `state` 参数支持数组（`state[]=pending&state[]=processing`）
- 订单编号路由支持数字、字母、`-` 与 `_`

## 依赖

- `siganushka/generic-bundle` 升级到 `^1.3`
- `siganushka/doctrine-contracts` 升级到 `^1.3`
- 显式依赖 `doctrine/doctrine-bundle: ^2.18|^3.0`
